<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserManagementService
{
    /**
     * Get users with filtering and pagination
     */
    public function getUsers(array $filters = []): LengthAwarePaginator;

    /**
     * Create a new user
     */
    public function createUser(array $userData, bool $generateReferralCode = false): User;

    /**
     * Update user data
     */
    public function updateUser(int $userId, array $userData): User;

    /**
     * Delete user
     */
    public function deleteUser(int $userId): bool;

    /**
     * Toggle user status (activate/deactivate)
     */
    public function toggleUserStatus(int $userId): User;

    /**
     * Generate referral code for user
     */
    public function generateReferralCodeForUser(int $userId): string;

    /**
     * Delete referral code for user
     */
    public function deleteReferralCodeForUser(int $userId): bool;

    /**
     * Get user referral statistics
     */
    public function getUserReferralStats(int $userId): array;

    /**
     * Get user management statistics
     */
    public function getUserStats(): array;

    /**
     * Bulk actions for users
     */
    public function bulkAction(string $action, array $userIds): array;

    /**
     * Export users data
     */
    public function exportUsers(array $filters = []): string;

    /**
     * Get users by role
     */
    public function getUsersByRole(string $roleName): Collection;

    /**
     * Get santri users specifically
     */
    public function getSantriUsers(): Collection;

    /**
     * Get wali users specifically
     */
    public function getWaliUsers(): Collection;

    /**
     * Check if user can be deleted
     */
    public function canDeleteUser(int $userId): bool;

    /**
     * Get user activity log
     */
    public function getUserActivityLog(int $userId, int $limit = 50): Collection;

    /**
     * Reset user password
     */
    public function resetUserPassword(int $userId, string $newPassword): bool;

    /**
     * Get user permissions based on role
     */
    public function getUserPermissions(int $userId): array;
}
