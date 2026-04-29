<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Services\UserManagementService;
use App\Services\Impl\UserManagementServiceImpl;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\DataTables;

class UserManagementController extends Controller
{
    private UserManagementService $userManagementService;

    public function __construct()
    {
        $this->userManagementService = new UserManagementServiceImpl();
    }

    /**
     * Show unified user management dashboard
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $roles = Role::all();
        $stats = $this->userManagementService->getUserStats();
        $jenjangList = \App\Models\Jenjang::with('jenjangKategori')->orderBy('jenjang_kategori_id')->orderBy('jenjang')->get();
        $kategoriList = \App\Models\Kategori::where('enabled', true)->orderBy('kategori')->get();

        return view('admin.user-management.index', [
            'page_title' => 'Manajemen User',
            'roles' => $roles,
            'stats' => $stats,
            'jenjangList' => $jenjangList,
            'kategoriList' => $kategoriList
        ]);
    }

    /**
     * Get users data with filtering (for DataTable server-side)
     */
    public function getUsers(Request $request)
    {
        // Check if this is a Select2 request - skip DataTables
        if ($request->get('format') === 'select2' || $request->has('select2')) {
            try {
                $filters = [
                    'role' => $request->get('role'),
                    'search' => $request->get('search'),
                    'per_page' => $request->get('per_page', 20)
                ];

                $users = $this->userManagementService->getUsers($filters);

                $formattedUsers = [];
                $userList = $users->items();
                foreach ($userList as $user) {
                    $name = $user->full_name ?: ('User #' . $user->id);
                    $phone = $user->phone ?: '';
                    $formattedUsers[] = [
                        'id' => $user->id,
                        'text' => $name . ($phone ? ' - ' . $phone : '')
                    ];
                }

                return response()->json([
                    'success' => true,
                    'results' => $formattedUsers,
                    'pagination' => [
                        'more' => $users->hasMorePages()
                    ]
                ]);
            } catch (\Exception $e) {
                \Log::error('Error getting users for Select2: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                    'request' => $request->all()
                ]);

                return response()->json([
                    'success' => false,
                    'results' => [],
                    'pagination' => ['more' => false],
                    'message' => 'Gagal mengambil data user: ' . $e->getMessage()
                ], 500);
            }
        }

        // DataTables request (for user management page)
        if ($request->ajax()) {
            $query = User::with(['role', 'referralCodes', 'assignedJenjang']);

            // Apply role filter
            if ($request->has('role') && $request->role) {
                $query->where('role_id', $request->role);
            }

            // Apply search filter
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('jenis_kelamin', 'like', "%{$search}%");
                });
            }

            return DataTables::of($query)
                ->addColumn('role_name', function ($user) {
                    return $user->role ? $user->role->name : '-';
                })
                ->addColumn('jenis_kelamin', function ($user) {
                    return $user->jenis_kelamin ? $user->jenis_kelamin : '-';
                })
                ->addColumn('assigned_jenjang_name', function ($user) {
                    if ($user->assignedJenjang) {
                        return '<span class="badge badge-info">' . $user->assignedJenjang->jenjang . '</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('referral_code', function ($user) {
                    if ($user->referralCodes && $user->referralCodes->count() > 0) {
                        return '<span class="badge badge-primary">' . $user->referralCodes->first()->referral_code . '</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('action', function ($user) {
                    $buttons = '<div class="btn-group">';
                    $buttons .= '<button type="button" class="btn btn-sm btn-primary" onclick="editUser(' . $user->id . ')" title="Edit User">
                                    <i class="fas fa-edit"></i>
                                </button>';

                    if ($user->referralCodes && $user->referralCodes->count() > 0) {
                        $buttons .= '<button type="button" class="btn btn-sm btn-warning" onclick="deleteReferralCode(' . $user->id . ')" title="Hapus Referral Code">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>';
                    } else {
                        $buttons .= '<button type="button" class="btn btn-sm btn-success" onclick="generateReferralCode(' . $user->id . ')" title="Generate Referral Code">
                                        <i class="fas fa-gift"></i>
                                    </button>';
                    }

                    $buttons .= '<button type="button" class="btn btn-sm btn-danger" onclick="deleteUser(' . $user->id . ')" title="Delete User">
                                    <i class="fas fa-trash"></i>
                                </button>';
                    $buttons .= '</div>';

                    return $buttons;
                })
                ->rawColumns(['assigned_jenjang_name', 'referral_code', 'action'])
                ->make();
        }

        // For non-AJAX requests, return JSON response (backward compatibility)
        try {
            $filters = [
                'role' => $request->get('role'),
                'search' => $request->get('search'),
                'per_page' => $request->get('per_page', 20)
            ];

            $users = $this->userManagementService->getUsers($filters);

            // Return paginated data for regular requests
            return response()->json([
                'success' => true,
                'data' => $users->items(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total()
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error getting users: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create new user or update existing user
     */
    public function store(Request $request): JsonResponse
    {
        // Check if this is an update operation
        if ($request->has('id') && !empty($request->id)) {
            return $this->update($request, $request->id);
        }

        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'role_id' => 'required|integer|exists:roles,id',
            'pin' => 'required|string|min:6',
            'generate_referral_code' => 'nullable|boolean',
            'assigned_jenjang_id' => 'nullable|integer|exists:jenjangs,id',
            'jenjang_id' => 'nullable|integer|exists:jenjangs,id',
            'kategori_id' => 'nullable|integer|exists:kategoris,id'
        ]);

        // Validasi jenjang aktif jika assigned_jenjang_id diisi
        if ($request->has('assigned_jenjang_id') && $request->assigned_jenjang_id) {
            $jenjang = \App\Models\Jenjang::find($request->assigned_jenjang_id);
            if (!$jenjang) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jenjang tidak ditemukan'
                ], 422);
            }
            if (!$jenjang->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jenjang yang dipilih tidak aktif. Pilih jenjang yang aktif.'
                ], 422);
            }
        }

        // Validasi untuk role Santri: wajib pilih jenjang dan kategori
        $role = \App\Models\Role::find($request->role_id);
        if ($role && $role->name === 'Santri') {
            if (!$request->has('jenjang_id') || !$request->jenjang_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Untuk role Santri, Jenjang wajib diisi'
                ], 422);
            }
            if (!$request->has('kategori_id') || !$request->kategori_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Untuk role Santri, Kategori Siswa wajib diisi'
                ], 422);
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $userData = $request->only([
                'full_name',
                'phone',
                'jenis_kelamin',
                'role_id',
                'pin',
                'assigned_jenjang_id',
                'jenjang_id',
                'kategori_id'
            ]);

            // Set jenjang_id dan kategori_id ke null untuk role selain Santri
            if ($role && $role->name !== 'Santri') {
                $userData['jenjang_id'] = null;
                $userData['kategori_id'] = null;
            }

            // Convert checkbox value to boolean
            $generateReferralCode = $request->has('generate_referral_code') && $request->get('generate_referral_code') == '1';

            $user = $this->userManagementService->createUser($userData, $generateReferralCode);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil dibuat',
                'data' => $user
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user
     */
    public function update(Request $request, $id): JsonResponse
    {
        // Debug: Log incoming request
        \Log::info('Update request received:', [
            'id' => $id,
            'request_data' => $request->all(),
            'method' => $request->method()
        ]);

        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'role_id' => 'required|integer|exists:roles,id',
            'pin' => 'nullable|string|min:6',
            'assigned_jenjang_id' => 'nullable|integer|exists:jenjangs,id',
            'jenjang_id' => 'nullable|integer|exists:jenjangs,id',
            'kategori_id' => 'nullable|integer|exists:kategoris,id'
        ]);

        // Validasi jenjang aktif jika assigned_jenjang_id diisi
        if ($request->has('assigned_jenjang_id') && $request->assigned_jenjang_id) {
            $jenjang = \App\Models\Jenjang::find($request->assigned_jenjang_id);
            if (!$jenjang) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jenjang tidak ditemukan'
                ], 422);
            }
            if (!$jenjang->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jenjang yang dipilih tidak aktif. Pilih jenjang yang aktif.'
                ], 422);
            }
        }

        // Validasi untuk role Santri: wajib pilih jenjang dan kategori
        $role = \App\Models\Role::find($request->role_id);
        if ($role && $role->name === 'Santri') {
            if (!$request->has('jenjang_id') || !$request->jenjang_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Untuk role Santri, Jenjang wajib diisi'
                ], 422);
            }
            if (!$request->has('kategori_id') || !$request->kategori_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Untuk role Santri, Kategori Siswa wajib diisi'
                ], 422);
            }
        }

        if ($validator->fails()) {
            \Log::info('Update validation failed:', [
                'errors' => $validator->errors(),
                'request_data' => $request->all(),
                'user_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $userData = $request->only([
                'full_name',
                'phone',
                'jenis_kelamin',
                'role_id',
                'assigned_jenjang_id',
                'jenjang_id',
                'kategori_id'
            ]);

            // Set jenjang_id dan kategori_id ke null untuk role selain Santri
            if ($role && $role->name !== 'Santri') {
                $userData['jenjang_id'] = null;
                $userData['kategori_id'] = null;
            }

            if ($request->has('pin') && !empty($request->pin)) {
                $userData['pin'] = $request->pin;
            }

            $user = $this->userManagementService->updateUser($id, $userData);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil diperbarui',
                'data' => $user
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete user
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->userManagementService->deleteUser($id);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle user status (activate/deactivate)
     */
    public function toggleStatus($id): JsonResponse
    {
        try {
            $user = $this->userManagementService->toggleUserStatus($id);

            return response()->json([
                'success' => true,
                'message' => 'Status user berhasil diperbarui',
                'data' => $user
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui status user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate referral code for user
     */
    public function generateReferralCode($id): JsonResponse
    {
        try {
            $code = $this->userManagementService->generateReferralCodeForUser($id);

            return response()->json([
                'success' => true,
                'message' => 'Kode referral berhasil dibuat',
                'data' => ['code' => $code]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat kode referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete referral code for user
     */
    public function deleteReferralCode($id): JsonResponse
    {
        try {
            $this->userManagementService->deleteReferralCodeForUser($id);

            return response()->json([
                'success' => true,
                'message' => 'Kode referral berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kode referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user referral statistics
     */
    public function getUserReferralStats($id): JsonResponse
    {
        try {
            $stats = $this->userManagementService->getUserReferralStats($id);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil statistik referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk actions for users
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:activate,deactivate,delete,generate_referral',
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $result = $this->userManagementService->bulkAction(
                $request->action,
                $request->user_ids
            );

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $result['data']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan aksi bulk: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export users data
     */
    public function export(Request $request): JsonResponse
    {
        try {
            $filters = [
                'role' => $request->get('role'),
                'status' => $request->get('status'),
                'search' => $request->get('search'),
                'format' => $request->get('format', 'excel')
            ];

            $filePath = $this->userManagementService->exportUsers($filters);

            return response()->json([
                'success' => true,
                'message' => 'Export berhasil',
                'data' => ['file_path' => $filePath]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user management statistics
     */
    public function getStats(): JsonResponse
    {
        try {
            $stats = $this->userManagementService->getUserStats();

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil statistik: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show user details
     */
    public function show($id): JsonResponse
    {
        try {
            $user = User::with(['role', 'jenjang', 'kategori', 'assignedJenjang', 'referralCodes', 'referralActivities'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $user
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get santri users
     */
    public function getSantriUsers(): JsonResponse
    {
        try {
            $santriUsers = $this->userManagementService->getSantriUsers();

            return response()->json([
                'success' => true,
                'data' => $santriUsers
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data santri: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get wali users
     */
    public function getWaliUsers(): JsonResponse
    {
        try {
            $waliUsers = $this->userManagementService->getWaliUsers();

            return response()->json([
                'success' => true,
                'data' => $waliUsers
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data wali: ' . $e->getMessage()
            ], 500);
        }
    }
}
