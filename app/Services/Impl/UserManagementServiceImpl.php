<?php

namespace App\Services\Impl;

use App\Services\UserManagementService;
use App\Services\ReferralService;
use App\Services\Impl\ReferralServiceImpl;
use App\Models\User;
use App\Models\Role;
use App\Models\ReferralActivity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UserManagementServiceImpl implements UserManagementService
{
    private ReferralService $referralService;

    public function __construct()
    {
        $this->referralService = new ReferralServiceImpl();
    }

    /**
     * Get users with filtering and pagination
     */
    public function getUsers(array $filters = []): LengthAwarePaginator
    {
        $query = User::with(['role', 'jenjang', 'kategori', 'referralCodes']);

        // Apply filters
        if (!empty($filters['role'])) {
            $query->where('role_id', $filters['role']);
        }

        if (!empty($filters['search']) && trim($filters['search']) !== '') {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('jenis_kelamin', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            // Since email_verified_at doesn't exist, we'll use a different approach
            // For now, we'll consider all users as active since they can login
            // You can modify this logic based on your business requirements
            if ($filters['status'] === 'active') {
                // All users are considered active for now
                // You can add your own logic here
            } elseif ($filters['status'] === 'inactive') {
                // No inactive users for now
                $query->where('id', 0); // This will return no results
            }
        }

        $perPage = $filters['per_page'] ?? 20;

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new user
     */
    public function createUser(array $userData, bool $generateReferralCode = false): User
    {
        return DB::transaction(function () use ($userData, $generateReferralCode) {
            // Hash password if provided
            // if (isset($userData['pin'])) {
            //     $userData['pin'] = Hash::make($userData['pin']);
            // }

            // Set default values
            $userData['email_verified_at'] = now();

            $user = User::create($userData);

            // Generate referral code if requested
            if ($generateReferralCode) {
                try {
                    $this->referralService->generateReferralCode($user->id);
                } catch (\Exception $e) {
                    Log::error('Failed to generate referral code for new user: ' . $e->getMessage(), [
                        'user_id' => $user->id
                    ]);
                }
            }

            return $user->load(['role', 'jenjang', 'kategori']);
        });
    }

    /**
     * Update user data
     */
    public function updateUser(int $userId, array $userData): User
    {
        $user = User::findOrFail($userId);

        // PIN is stored directly without hashing
        // if (isset($userData['pin'])) {
        //     $userData['pin'] = Hash::make($userData['pin']);
        // }

        $user->update($userData);

        return $user->load(['role', 'jenjang', 'kategori', 'referralCodes']);
    }

    /**
     * Delete user
     * Perbaikan: Hapus semua data terkait termasuk biodata fields, wali, files, dll
     */
    public function deleteUser(int $userId): bool
    {
        if (!$this->canDeleteUser($userId)) {
            throw new \Exception('User tidak dapat dihapus karena memiliki data terkait');
        }

        return DB::transaction(function () use ($userId) {
            $user = User::with(['role', 'biodataFields'])->findOrFail($userId);
            $roleName = $user->role->name ?? '';

            // Delete all files BEFORE deleting database records
            // 1. Delete biodata files
            $this->deleteUserBiodataFiles($user);

            // 2. Delete user files from users table (photo, akte_kelahiran_path, dll)
            $this->deleteUserTableFiles($user);

            // Delete database records
            // Delete all biodata fields
            $user->biodataFields()->delete();

            // Delete all wali data
            $user->wali()->delete();

            // Delete all form answers
            $user->formAnswer()->delete();

            // Delete all tagihan (keuangan)
            $user->tagihans()->delete();

            // Delete all keuangan data
            $user->keuangan()->delete();

            // Delete terms
            $user->terms()->delete();

            // Handle referral data based on role
            if (in_array($roleName, ['Santri', 'Wali'])) {
                // Delete referral codes permanently
                $user->referralCodes()->delete();

                // Cancel pending referral relationships
                $user->referralsGiven()->where('status', 'pending')->update([
                    'status' => 'cancelled',
                    'completed_at' => now()
                ]);

                $user->referralsReceived()->where('status', 'pending')->update([
                    'status' => 'cancelled',
                    'completed_at' => now()
                ]);

                // Cancel pending rewards
                $user->referralRewards()->where('status', 'pending')->update([
                    'status' => 'cancelled'
                ]);

                // Delete all referral relationships (both given and received)
                // Note: Only delete if no completed referrals (already checked in canDeleteUser)
                $user->referralsGiven()->delete();
                $user->referralsReceived()->delete();

                // Delete all referral rewards
                $user->referralRewards()->delete();

                // Delete all referral activities
                $user->referralActivities()->delete();
            } else {
                // For other roles, delete all referral data
                $user->referralCodes()->delete();
                $user->referralsGiven()->delete();
                $user->referralsReceived()->delete();
                $user->referralRewards()->delete();
                $user->referralActivities()->delete();
            }

            // Hard delete the user (konsisten dengan deleteSantri)
            $user->delete();

            // Invalidate cache
            \Illuminate\Support\Facades\Cache::forget("biodata_fields_user_{$userId}");
            \Illuminate\Support\Facades\Cache::forget("biodata_fields_{$userId}");
            \Illuminate\Support\Facades\Cache::forget("users_table_columns");

            // Log the deletion activity
            Log::info("User deleted: {$user->full_name} (ID: {$userId}, Role: {$roleName})");

            return true;
        });
    }

    /**
     * Delete all files from users table (photo, akte_kelahiran_path, dll)
     */
    private function deleteUserTableFiles(User $user): void
    {
        try {
            // List of file columns in users table
            $fileColumns = ['photo', 'akte_kelahiran_path'];

            foreach ($fileColumns as $column) {
                if (isset($user->$column) && !empty($user->$column)) {
                    $filePath = $user->$column;
                    if (Storage::disk('public')->exists($filePath)) {
                        try {
                            Storage::disk('public')->delete($filePath);
                        } catch (\Exception $e) {
                            Log::warning("Failed to delete user table file: {$filePath}", [
                                'user_id' => $user->id,
                                'column' => $column,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Error deleting user table files", [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw - continue with user deletion even if file deletion fails
        }
    }

    /**
     * Delete all biodata files for a user
     */
    private function deleteUserBiodataFiles(User $user): void
    {
        try {
            // Get all biodata fields for this user (eager load untuk avoid N+1)
            $biodataFields = $user->biodataFields;

            if (!$biodataFields || $biodataFields->isEmpty()) {
                // No biodata fields, but still try to delete directory
                $biodataDir = 'biodata/' . $user->id;
                if (Storage::disk('public')->exists($biodataDir)) {
                    try {
                        Storage::disk('public')->deleteDirectory($biodataDir);
                    } catch (\Exception $e) {
                        Log::warning("Failed to delete biodata directory during user deletion", [
                            'directory' => $biodataDir,
                            'user_id' => $user->id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                return;
            }

            foreach ($biodataFields as $biodataField) {
                $fieldValue = $biodataField->field_value;
                if (empty($fieldValue)) {
                    continue;
                }

                // Parse file paths (bisa JSON array atau single string)
                $files = [];
                if (is_string($fieldValue)) {
                    $decoded = json_decode($fieldValue, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $files = $decoded;
                    } else {
                        $files = [$fieldValue];
                    }
                } elseif (is_array($fieldValue)) {
                    $files = $fieldValue;
                }

                // Delete files
                foreach ($files as $filePath) {
                    if (!empty($filePath) && Storage::disk('public')->exists($filePath)) {
                        try {
                            Storage::disk('public')->delete($filePath);
                        } catch (\Exception $e) {
                            Log::warning("Failed to delete biodata file during user deletion", [
                                'file_path' => $filePath,
                                'user_id' => $user->id,
                                'field_name' => $biodataField->field_name,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }

            // Also delete biodata directory if exists
            $biodataDir = 'biodata/' . $user->id;
            if (Storage::disk('public')->exists($biodataDir)) {
                try {
                    Storage::disk('public')->deleteDirectory($biodataDir);
                } catch (\Exception $e) {
                    Log::warning("Failed to delete biodata directory during user deletion", [
                        'directory' => $biodataDir,
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error("Error deleting user biodata files", [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw - continue with user deletion even if file deletion fails
        }
    }

    /**
     * Toggle user status (activate/deactivate)
     */
    public function toggleUserStatus(int $userId): User
    {
        $user = User::findOrFail($userId);

        // Since email_verified_at doesn't exist, we'll use a different approach
        // For now, we'll just return the user without changes
        // You can implement your own status logic here

        return $user->load(['role', 'jenjang', 'kategori']);
    }

    /**
     * Generate referral code for user
     */
    public function generateReferralCodeForUser(int $userId): string
    {
        return $this->referralService->generateReferralCode($userId);
    }

    /**
     * Delete referral code for user
     */
    public function deleteReferralCodeForUser(int $userId): bool
    {
        $user = User::findOrFail($userId);

        // Get referral codes before deletion for logging
        $referralCodes = $user->referralCodes()->get();

        // Delete all referral codes for this user permanently
        $deletedCount = $user->referralCodes()->delete();

        Log::info("Referral codes permanently deleted for user: {$user->full_name} (ID: {$userId}). Deleted {$deletedCount} codes: " . $referralCodes->pluck('referral_code')->join(', '));

        return true;
    }

    /**
     * Get user referral statistics
     */
    public function getUserReferralStats(int $userId): array
    {
        return $this->referralService->getReferralStats($userId);
    }

    /**
     * Get user management statistics
     */
    public function getUserStats(): array
    {
        try {
            // Only count santri role (role_id = 2)
            $totalUsers = User::where('role_id', 2)->count();
            // Since email_verified_at doesn't exist, we'll consider all santri as active
            $activeUsers = User::where('role_id', 2)->count();
            $inactiveUsers = 0;

            // Fix the usersByRole query - use join instead of with() when using groupBy (only santri)
            $usersByRole = DB::table('users')
                ->join('roles', 'users.role_id', '=', 'roles.id')
                ->where('users.role_id', 2) // Only santri role
                ->select('roles.name', DB::raw('count(*) as count'))
                ->groupBy('roles.name')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->name => $item->count];
                });

            $usersWithReferralCodes = User::where('role_id', 2)->whereHas('referralCodes')->count();
            $totalReferralCodes = DB::table('user_referral_codes')
                ->join('users', 'user_referral_codes.user_id', '=', 'users.id')
                ->where('users.role_id', 2)
                ->count();
            $activeReferralCodes = DB::table('user_referral_codes')
                ->join('users', 'user_referral_codes.user_id', '=', 'users.id')
                ->where('users.role_id', 2)
                ->where('user_referral_codes.is_active', true)
                ->count();

            return [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'users_by_role' => $usersByRole,
                'users_with_referral_codes' => $usersWithReferralCodes,
                'total_referral_codes' => $totalReferralCodes,
                'active_referral_codes' => $activeReferralCodes,
                'recent_registrations' => User::where('role_id', 2)->latest()->limit(10)->get(['id', 'full_name', 'phone', 'created_at'])
            ];
        } catch (\Exception $e) {
            \Log::error('Error in getUserStats: ' . $e->getMessage());
            return [
                'total_users' => 0,
                'active_users' => 0,
                'inactive_users' => 0,
                'users_by_role' => collect(),
                'users_with_referral_codes' => 0,
                'total_referral_codes' => 0,
                'active_referral_codes' => 0,
                'recent_registrations' => collect()
            ];
        }
    }

    /**
     * Bulk actions for users
     */
    public function bulkAction(string $action, array $userIds): array
    {
        $results = [];
        $successCount = 0;
        $errorCount = 0;

        foreach ($userIds as $userId) {
            try {
                switch ($action) {
                    case 'activate':
                        $this->toggleUserStatus($userId);
                        $successCount++;
                        break;
                    case 'deactivate':
                        $this->toggleUserStatus($userId);
                        $successCount++;
                        break;
                    case 'delete':
                        if ($this->canDeleteUser($userId)) {
                            $this->deleteUser($userId);
                            $successCount++;
                        } else {
                            $errorCount++;
                        }
                        break;
                    case 'generate_referral':
                        $this->generateReferralCodeForUser($userId);
                        $successCount++;
                        break;
                }
            } catch (\Exception $e) {
                $errorCount++;
                Log::error("Bulk action failed for user {$userId}: " . $e->getMessage());
            }
        }

        return [
            'message' => "Aksi {$action} berhasil dilakukan pada {$successCount} user" .
                ($errorCount > 0 ? ", {$errorCount} gagal" : ""),
            'data' => [
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'total_processed' => count($userIds)
            ]
        ];
    }

    /**
     * Export users data
     */
    public function exportUsers(array $filters = []): string
    {
        $users = $this->getUsers($filters);

        $filename = 'users_export_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = storage_path('app/exports/' . $filename);

        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        $file = fopen($filepath, 'w');

        // Write CSV headers
        fputcsv($file, [
            'ID',
            'Nama Lengkap',
            'Phone',
            'Email',
            'Role',
            'Jenjang',
            'Kategori',
            'Status',
            'Kode Referral',
            'Tanggal Dibuat',
            'Tanggal Diperbarui'
        ]);

        // Write user data
        foreach ($users as $user) {
            fputcsv($file, [
                $user->id,
                $user->full_name,
                $user->phone,
                $user->email,
                $user->role->name ?? '',
                $user->jenjang->jenjang ?? '',
                $user->kategori->kategori ?? '',
                $user->email_verified_at ? 'Aktif' : 'Tidak Aktif',
                $user->getActiveReferralCode() ?? '',
                $user->created_at->format('Y-m-d H:i:s'),
                $user->updated_at->format('Y-m-d H:i:s')
            ]);
        }

        fclose($file);

        return $filepath;
    }

    /**
     * Get users by role
     */
    public function getUsersByRole(string $roleName): Collection
    {
        return User::whereHas('role', function ($query) use ($roleName) {
            $query->where('name', $roleName);
        })->with(['role', 'jenjang', 'kategori', 'referralCodes'])->get();
    }

    /**
     * Get santri users specifically
     */
    public function getSantriUsers(): Collection
    {
        return $this->getUsersByRole('Santri');
    }

    /**
     * Get wali users specifically
     */
    public function getWaliUsers(): Collection
    {
        return $this->getUsersByRole('Wali');
    }

    /**
     * Check if user can be deleted
     */
    public function canDeleteUser(int $userId): bool
    {
        $user = User::findOrFail($userId);
        $roleName = $user->role->name ?? '';

        // Check if user has important relationships
        $hasReferrals = $user->referralsGiven()->exists() || $user->referralsReceived()->exists();
        $hasReferralCodes = $user->referralCodes()->exists();
        $hasFormAnswers = $user->formAnswer()->exists();
        $hasWaliData = $user->wali()->exists();

        // For santri and wali users, we can delete them even if they have referrals
        // as long as they don't have completed referrals or important form data
        if (in_array($roleName, ['Santri', 'Wali'])) {
            // Check for completed referrals (these should not be deleted)
            $hasCompletedReferrals = $user->referralsGiven()
                ->where('status', 'completed')
                ->exists() || $user->referralsReceived()
                ->where('status', 'completed')
                ->exists();

            // Check for claimed rewards
            $hasClaimedRewards = $user->referralRewards()
                ->where('status', 'claimed')
                ->exists();

            // Santri and wali can be deleted if they don't have completed referrals or claimed rewards
            return !$hasCompletedReferrals && !$hasClaimedRewards;
        }

        // For other roles (Administrator, Staff), be more restrictive
        return !$hasReferrals && !$hasReferralCodes && !$hasFormAnswers;
    }

    /**
     * Get user activity log
     */
    public function getUserActivityLog(int $userId, int $limit = 50): Collection
    {
        return ReferralActivity::where('user_id', $userId)
            ->with('referralRelationship')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Reset user password
     */
    public function resetUserPassword(int $userId, string $newPassword): bool
    {
        $user = User::findOrFail($userId);
        $user->update(['pin' => Hash::make($newPassword)]);

        return true;
    }

    /**
     * Get user permissions based on role
     */
    public function getUserPermissions(int $userId): array
    {
        $user = User::with('role')->findOrFail($userId);

        $permissions = [
            'Administrator' => [
                'user_management' => true,
                'referral_management' => true,
                'system_settings' => true,
                'view_all_data' => true,
                'export_data' => true
            ],
            'Staff' => [
                'user_management' => false,
                'referral_management' => true,
                'system_settings' => false,
                'view_all_data' => false,
                'export_data' => false
            ],
            'Santri' => [
                'user_management' => false,
                'referral_management' => false,
                'system_settings' => false,
                'view_all_data' => false,
                'export_data' => false
            ]
        ];

        return $permissions[$user->role->name] ?? [];
    }
}
