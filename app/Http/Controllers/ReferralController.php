<?php

namespace App\Http\Controllers;

use App\Services\ReferralService;
use App\Services\Impl\ReferralServiceImpl;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\DataTables;

class ReferralController extends Controller
{
    private ReferralService $referralService;

    public function __construct()
    {
        $this->referralService = new ReferralServiceImpl();
    }

    /**
     * Show referral dashboard.
     */
    public function dashboard()
    {
        $user = Session::get('user');
        if (!$user) {
            return redirect('/login')->with('error', 'Silakan login terlebih dahulu');
        }

        $dashboardData = $this->referralService->getReferralDashboard($user->id);

        return view('referral.dashboard', [
            'user' => $user,
            'dashboard' => $dashboardData,
            'page_title' => 'Dashboard Referal'
        ]);
    }

    /**
     * Get referral statistics (API).
     */
    public function getStats(): JsonResponse
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $stats = $this->referralService->getReferralStats($user->id);

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Validate referral code (API).
     */
    public function validateCode(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Kode referral tidak valid',
                'errors' => $validator->errors()
            ], 200);
        }

        // Normalize code to uppercase
        $code = strtoupper(trim($request->code));
        $referrer = $this->referralService->validateReferralCode($code);

        if (!$referrer) {
            return response()->json([
                'success' => false,
                'message' => 'Kode referral tidak ditemukan atau sudah tidak aktif'
            ], 200);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode referral valid',
            'data' => [
                'referrer_name' => $referrer->full_name,
                'code' => $code
            ]
        ]);
    }

    /**
     * Generate new referral code.
     */
    public function generateCode(): JsonResponse
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $code = $this->referralService->generateReferralCode($user->id);

            return response()->json([
                'success' => true,
                'message' => 'Kode referal berhasil dibuat',
                'data' => ['code' => $code]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat kode referal: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available rewards.
     */
    public function getRewards(): JsonResponse
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $rewards = $this->referralService->getAvailableRewards($user->id);

        return response()->json([
            'success' => true,
            'data' => $rewards
        ]);
    }

    /**
     * Claim a reward (disabled - cukup total reward valid, tidak perlu claim).
     */
    public function claimReward(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Fitur claim reward dinonaktifkan. Total reward valid ditampilkan di dashboard.'
        ], 410);
    }

    /**
     * Get referral history.
     */
    public function getHistory(Request $request): JsonResponse
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $limit = $request->get('limit', 20);
        $history = $this->referralService->getReferralHistory($user->id, $limit);

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }

    /**
     * Share referral code.
     */
    public function shareCode(Request $request): JsonResponse
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20',
            'method' => 'required|string|in:whatsapp,sms,email,manual'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $this->referralService->logReferralShare($user->id, $request->code, $request->method);

            return response()->json([
                'success' => true,
                'message' => 'Aktivitas berbagi kode berhasil dicatat'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mencatat aktivitas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle referral code status.
     */
    public function toggleCodeStatus(Request $request, $id = null): JsonResponse
    {
        // Handle admin toggle by ID
        if ($id) {
            try {
                $code = \App\Models\UserReferralCode::findOrFail($id);
                $code->is_active = !$code->is_active;
                $code->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Status kode berhasil diperbarui'
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to toggle code status: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui status kode'
                ], 500);
            }
        }

        // Handle user toggle by code
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20',
            'action' => 'required|string|in:activate,deactivate'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            if ($request->action === 'activate') {
                $success = $this->referralService->reactivateReferralCode($user->id, $request->code);
                $message = 'Kode referal berhasil diaktifkan';
            } else {
                $success = $this->referralService->deactivateReferralCode($user->id, $request->code);
                $message = 'Kode referal berhasil dinonaktifkan';
            }

            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengubah status kode referal'
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get referral code sharing links.
     */
    public function getSharingLinks(): JsonResponse
    {
        $user = Session::get('user');
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $code = $this->referralService->getReferralStats($user->id)['active_code'];

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => 'Kode referal tidak ditemukan'
            ], 404);
        }

        $baseUrl = config('app.url');
        $message = "Halo! Saya ingin mengundang Anda untuk bergabung di PSB Istiqomah Sambas. Gunakan kode referal saya: {$code} untuk mendapatkan bonus khusus!";

        $links = [
            'whatsapp' => "https://wa.me/?text=" . urlencode($message),
            'sms' => "sms:?body=" . urlencode($message),
            'email' => "mailto:?subject=Undangan PSB Istiqomah Sambas&body=" . urlencode($message),
            'copy_text' => $message
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'code' => $code,
                'links' => $links
            ]
        ]);
    }

    // Admin Dashboard Methods
    public function adminDashboard()
    {
        $stats = $this->getAdminStatsData();
        return response()->view('admin.referral.dashboard', [
            'page_title' => 'Dashboard Referral Admin',
            'stats' => $stats
        ]);
    }

    public function adminCodes()
    {
        return response()->view('admin.referral.codes', [
            'page_title' => 'Manajemen Kode Referral'
        ]);
    }

    public function adminRelationships()
    {
        return response()->view('admin.referral.relationships', [
            'page_title' => 'Relasi Referral'
        ]);
    }

    public function adminRewards()
    {
        return response()->view('admin.referral.rewards', [
            'page_title' => 'Manajemen Reward'
        ]);
    }

    public function adminActivities()
    {
        return response()->view('admin.referral.activities', [
            'page_title' => 'Aktivitas Referral'
        ]);
    }

    public function adminSettings()
    {
        return response()->view('admin.referral.settings', [
            'page_title' => 'Pengaturan Referral'
        ]);
    }

    // Admin API Methods
    public function getAdminStats()
    {
        try {
            $stats = $this->getAdminStatsData();
            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get admin stats: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil statistik'
            ], 500);
        }
    }

    public function getAdminCodes(Request $request)
    {
        try {
            $query = \App\Models\UserReferralCode::with('user')->select('user_referral_codes.*');

            return DataTables::of($query)
                ->filter(function ($query) use ($request) {
                    // Status filter
                    if (request()->has('status') && !empty(request('status'))) {
                        $query->where('is_active', request('status') === 'active');
                    }

                    // Date filters
                    if (request()->has('start_date') && !empty(request('start_date'))) {
                        $query->whereDate('created_at', '>=', request('start_date'));
                    }

                    if (request()->has('end_date') && !empty(request('end_date'))) {
                        $query->whereDate('created_at', '<=', request('end_date'));
                    }

                    // Custom search filter (from searchInput)
                    if (request()->has('search') && !empty(request('search'))) {
                        $searchValue = request('search');
                        $query->where(function ($q) use ($searchValue) {
                            $q->where('referral_code', 'like', "%{$searchValue}%")
                                ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                                    $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                        ->orWhere('phone', 'like', "%{$searchValue}%")
                                        ->orWhere('email', 'like', "%{$searchValue}%");
                                });
                        });
                    }

                    // DataTables default search functionality
                    if (request()->has('search') && isset(request('search')['value']) && !empty(request('search')['value'])) {
                        $searchValue = request('search')['value'];
                        $query->where(function ($q) use ($searchValue) {
                            $q->where('referral_code', 'like', "%{$searchValue}%")
                                ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                                    $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                        ->orWhere('phone', 'like', "%{$searchValue}%")
                                        ->orWhere('email', 'like', "%{$searchValue}%");
                                });
                        });
                    }
                })
                ->addIndexColumn()
                ->addColumn('referral_code_formatted', function ($code) {
                    return '<span class="badge badge-light-primary">' . $code->referral_code . '</span>';
                })
                ->addColumn('user_name', function ($code) {
                    if (!$code->user) return 'Unknown';
                    return '<div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-primary">
                                        <i class="ki-outline ki-user fs-6"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-bold">' . ($code->user->full_name ?? $code->user->name ?? 'User #' . $code->user->id) . '</div>
                                    <div class="text-muted fs-7">' . ($code->user->phone ?? '') . '</div>
                                </div>
                            </div>';
                })
                ->addColumn('status_badge', function ($code) {
                    $badgeClass = $code->is_active ? 'success' : 'danger';
                    $statusText = $code->is_active ? 'Aktif' : 'Tidak Aktif';
                    return '<span class="badge badge-light-' . $badgeClass . '">' . $statusText . '</span>';
                })
                ->addColumn('created_at_formatted', function ($code) {
                    return $code->created_at ? $code->created_at->format('d/m/Y') : '-';
                })
                ->addColumn('expires_at_formatted', function ($code) {
                    return $code->expires_at ? $code->expires_at->format('d/m/Y') : 'Tidak ada';
                })
                ->addColumn('usage_count', function ($code) {
                    $count = \App\Models\ReferralRelationship::where('referral_code_used', $code->referral_code)->count();
                    return '<span class="badge badge-light-info">' . $count . '</span>';
                })
                ->addColumn('action', function ($code) {
                    $toggleBtnClass = $code->is_active ? 'warning' : 'success';
                    $toggleIcon = $code->is_active ? 'cross' : 'check';
                    $toggleTitle = $code->is_active ? 'Nonaktifkan' : 'Aktifkan';

                    return '<div class="d-flex gap-2 justify-content-center">
                                <button type="button" class="btn btn-sm btn-icon btn-' . $toggleBtnClass . '" 
                                        onclick="toggleCodeStatus(' . $code->id . ', ' . ($code->is_active ? 'true' : 'false') . ')"
                                        title="' . $toggleTitle . '">
                                    <i class="ki-outline ki-' . $toggleIcon . '"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-primary" 
                                        onclick="viewCodeDetails(' . $code->id . ')"
                                        title="Detail">
                                    <i class="ki-outline ki-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-danger" 
                                        onclick="deleteCode(' . $code->id . ')"
                                        title="Hapus">
                                    <i class="ki-outline ki-trash"></i>
                                </button>
                            </div>';
                })
                ->rawColumns(['referral_code_formatted', 'user_name', 'status_badge', 'usage_count', 'action'])
                ->orderColumn('created_at', 'created_at $1')
                ->orderColumn('usage_count', function ($query, $order) {
                    $direction = strtolower($order) === 'asc' ? 'asc' : 'desc';
                    $query->orderByRaw(
                        '(SELECT COUNT(*) FROM referral_relationships WHERE referral_relationships.referral_code_used = user_referral_codes.referral_code) ' . $direction
                    );
                })
                ->make(true);
        } catch (\Exception $e) {
            Log::error('Failed to get admin codes: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data kode referral'
            ], 500);
        }
    }

    public function getAdminCodeDetails($id)
    {
        try {
            $code = \App\Models\UserReferralCode::with(['user.role'])
                ->findOrFail($id);

            $activeCondition = \App\Models\Settings::get('referral_valid_condition', 'formulir');

            // Calculate usage count
            $relationships = \App\Models\ReferralRelationship::where('referral_code_used', $code->referral_code)
                ->with(['referred.nomorPendaftaran'])
                ->orderBy('created_at')
                ->get();

            $code->usage_count = $relationships->count();

            // User IDs that have paid formulir
            $referredIds = $relationships->pluck('referred_id')->unique()->values()->all();
            
            $paidFormulirUserIds = \App\Models\Tagihan::whereIn('user_id', $referredIds)
                ->where('item_type', 'formulir')
                ->whereIn('status', ['paid', 'settlement'])
                ->pluck('user_id')
                ->unique()
                ->flip()
                ->all();

            $paidTermUserIds = \App\Models\Tagihan::whereIn('user_id', $referredIds)
                ->where('item_type', 'term')
                ->whereIn('status', ['paid', 'settlement'])
                ->pluck('user_id')
                ->unique()
                ->flip()
                ->all();

            $usages = [];
            $totalValid = 0;
            $totalTidakValid = 0;
            $no = 1;
            foreach ($relationships as $rel) {
                $referred = $rel->referred;
                if (!$referred) {
                    continue;
                }
                
                $isPaidFormulir = isset($paidFormulirUserIds[$referred->id]);
                $isPaidTerm = isset($paidTermUserIds[$referred->id]);
                
                $isValid = ($activeCondition === 'term') ? $isPaidTerm : $isPaidFormulir;
                
                if ($isValid) {
                    $totalValid++;
                } else {
                    $totalTidakValid++;
                }
                $usages[] = [
                    'no' => $no,
                    'nama' => $referred->full_name ?? $referred->name ?? 'User #' . $referred->id,
                    'nomor_pendaftaran' => $referred->nomorPendaftaran->nomor ?? '-',
                    'phone' => $referred->phone ?? '-',
                    'is_paid_formulir' => $isPaidFormulir,
                    'is_paid_term' => $isPaidTerm,
                    'status_bayar_pendaftaran' => $isPaidFormulir ? 'Sudah Bayar' : 'Belum Bayar', // Keep for backward compat if needed
                    'status_bayar_value' => $isValid ? 'valid' : 'tidak_valid',
                ];
                $no++;
            }
            
            $code->active_condition = $activeCondition;

            $code->usages = $usages;
            $code->total_valid = $totalValid;
            $code->total_tidak_valid = $totalTidakValid;

            return response()->json([
                'success' => true,
                'data' => $code
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get code details: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail kode referral'
            ], 500);
        }
    }

    public function getAdminRelationships(Request $request)
    {
        try {
            $query = \App\Models\ReferralRelationship::with(['referrer', 'referred'])->select('referral_relationships.*');

            return DataTables::of($query)
                ->filter(function ($query) use ($request) {
                    // Status filter
                    if (request()->has('status') && !empty(request('status'))) {
                        $query->where('status', request('status'));
                    }

                    // Date filters
                    if (request()->has('start_date') && !empty(request('start_date'))) {
                        $query->whereDate('referral_relationships.created_at', '>=', request('start_date'));
                    }

                    if (request()->has('end_date') && !empty(request('end_date'))) {
                        $query->whereDate('referral_relationships.created_at', '<=', request('end_date'));
                    }

                    // Custom search filter (from searchInput)
                    if (request()->has('custom_search') && !empty(request('custom_search'))) {
                        $searchValue = request('custom_search');
                        $query->where(function ($q) use ($searchValue) {
                            $q->where('referral_code_used', 'like', "%{$searchValue}%")
                                ->orWhereHas('referrer', function ($userQuery) use ($searchValue) {
                                    $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                        ->orWhere('phone', 'like', "%{$searchValue}%")
                                        ->orWhere('email', 'like', "%{$searchValue}%");
                                })
                                ->orWhereHas('referred', function ($userQuery) use ($searchValue) {
                                    $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                        ->orWhere('phone', 'like', "%{$searchValue}%")
                                        ->orWhere('email', 'like', "%{$searchValue}%");
                                });
                        });
                    }
                })
                ->addIndexColumn()
                ->addColumn('referrer_name', function ($rel) {
                    if (!$rel->referrer) return 'Unknown';
                    return '<div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-primary">
                                        <i class="ki-outline ki-user fs-6"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-bold">' . ($rel->referrer->full_name ?? $rel->referrer->name ?? 'User #' . $rel->referrer->id) . '</div>
                                    <div class="text-muted fs-7">' . ($rel->referrer->phone ?? '') . '</div>
                                </div>
                            </div>';
                })
                ->addColumn('referred_name', function ($rel) {
                    if (!$rel->referred) return 'Unknown';
                    return '<div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-success">
                                        <i class="ki-outline ki-user fs-6"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-bold">' . ($rel->referred->full_name ?? $rel->referred->name ?? 'User #' . $rel->referred->id) . '</div>
                                    <div class="text-muted fs-7">' . ($rel->referred->phone ?? '') . '</div>
                                </div>
                            </div>';
                })
                ->addColumn('referral_code_used_badge', function ($rel) {
                    return '<span class="badge badge-light-info">' . $rel->referral_code_used . '</span>';
                })
                ->addColumn('status_badge', function ($rel) {
                    $colorMap = [
                        'completed' => 'success',
                        'pending' => 'warning',
                        'cancelled' => 'danger'
                    ];
                    $textMap = [
                        'completed' => 'Berhasil',
                        'pending' => 'Pending',
                        'cancelled' => 'Dibatalkan'
                    ];
                    $color = $colorMap[$rel->status] ?? 'secondary';
                    $text = $textMap[$rel->status] ?? $rel->status;
                    return '<span class="badge badge-light-' . $color . '">' . $text . '</span>';
                })
                ->addColumn('reward_status_badge', function ($rel) {
                    $colorMap = [
                        'given' => 'success',
                        'pending' => 'warning',
                        'expired' => 'danger'
                    ];
                    $textMap = [
                        'given' => 'Diberikan',
                        'pending' => 'Pending',
                        'expired' => 'Expired'
                    ];
                    $color = $colorMap[$rel->reward_status] ?? 'secondary';
                    $text = $textMap[$rel->reward_status] ?? $rel->reward_status;
                    return '<span class="badge badge-light-' . $color . '">' . $text . '</span>';
                })
                ->addColumn('created_at_formatted', function ($rel) {
                    return $rel->created_at ? $rel->created_at->format('d/m/Y') : '-';
                })
                ->addColumn('action', function ($rel) {
                    return '<div class="d-flex gap-2 justify-content-center">
                                <button type="button" class="btn btn-sm btn-icon btn-primary" 
                                        onclick="viewRelationshipDetails(' . $rel->id . ')"
                                        title="Detail">
                                    <i class="ki-outline ki-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-danger" 
                                        onclick="deleteRelationship(' . $rel->id . ')"
                                        title="Hapus">
                                    <i class="ki-outline ki-trash"></i>
                                </button>
                            </div>';
                })
                ->rawColumns(['referrer_name', 'referred_name', 'referral_code_used_badge', 'status_badge', 'reward_status_badge', 'action'])
                ->orderColumn('created_at', 'created_at $1')
                ->make(true);
        } catch (\Exception $e) {
            Log::error('Failed to get admin relationships: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data relasi referral'
            ], 500);
        }
    }

    public function getAdminRelationshipDetails($id)
    {
        try {
            $relationship = \App\Models\ReferralRelationship::with(['referrer', 'referred', 'rewards', 'activities'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $relationship
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get relationship details: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail relasi referral'
            ], 500);
        }
    }

    public function getAdminRewards(Request $request)
    {
        try {
            $query = \App\Models\ReferralReward::with(['user', 'referralRelationship'])->select('referral_rewards.*');

            return DataTables::of($query)
                ->filter(function ($query) use ($request) {
                    // Status filter
                    if (request()->has('status') && !empty(request('status'))) {
                        $query->where('status', request('status'));
                    }

                    // Type filter
                    if (request()->has('type') && !empty(request('type'))) {
                        $query->where('reward_type', request('type'));
                    }

                    // Date filter
                    if (request()->has('date') && !empty(request('date'))) {
                        $query->whereDate('created_at', request('date'));
                    }

                    // Custom search filter (from searchInput)
                    if (request()->has('search') && !empty(request('search'))) {
                        $searchValue = request('search');
                        $query->where(function ($q) use ($searchValue) {
                            $q->whereHas('user', function ($userQuery) use ($searchValue) {
                                $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                    ->orWhere('phone', 'like', "%{$searchValue}%")
                                    ->orWhere('email', 'like', "%{$searchValue}%");
                            });
                        });
                    }

                    // DataTables default search functionality
                    if (request()->has('search') && isset(request('search')['value']) && !empty(request('search')['value'])) {
                        $searchValue = request('search')['value'];
                        $query->where(function ($q) use ($searchValue) {
                            $q->whereHas('user', function ($userQuery) use ($searchValue) {
                                $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                    ->orWhere('phone', 'like', "%{$searchValue}%")
                                    ->orWhere('email', 'like', "%{$searchValue}%");
                            });
                        });
                    }
                })
                ->addIndexColumn()
                ->addColumn('user_name', function ($reward) {
                    if (!$reward->user) return 'Unknown';
                    return '<div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-primary">
                                        <i class="ki-outline ki-user fs-6"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-bold">' . ($reward->user->full_name ?? $reward->user->name ?? 'User #' . $reward->user->id) . '</div>
                                    <div class="text-muted fs-7">' . ($reward->user->phone ?? '') . '</div>
                                </div>
                            </div>';
                })
                ->addColumn('reward_type_badge', function ($reward) {
                    $colorMap = [
                        'points' => 'primary',
                        'discount' => 'success',
                        'cashback' => 'warning'
                    ];
                    $textMap = [
                        'points' => 'Points',
                        'discount' => 'Discount',
                        'cashback' => 'Cashback'
                    ];
                    $color = $colorMap[$reward->reward_type] ?? 'secondary';
                    $text = $textMap[$reward->reward_type] ?? $reward->reward_type;
                    return '<span class="badge badge-light-' . $color . '">' . $text . '</span>';
                })
                ->addColumn('reward_value_formatted', function ($reward) {
                    switch ($reward->reward_type) {
                        case 'points':
                            return '<div class="fw-bold">' . number_format($reward->reward_value, 0, ',', '.') . ' Points</div>';
                        case 'discount':
                            return '<div class="fw-bold">' . $reward->reward_value . '%</div>';
                        case 'cashback':
                            return '<div class="fw-bold">Rp ' . number_format($reward->reward_value, 0, ',', '.') . '</div>';
                        default:
                            return $reward->reward_value;
                    }
                })
                ->addColumn('status_badge', function ($reward) {
                    $colorMap = [
                        'claimed' => 'success',
                        'pending' => 'warning',
                        'expired' => 'danger',
                        'rejected' => 'danger'
                    ];
                    $textMap = [
                        'claimed' => 'Diklaim',
                        'pending' => 'Pending',
                        'expired' => 'Expired',
                        'rejected' => 'Ditolak'
                    ];
                    $color = $colorMap[$reward->status] ?? 'secondary';
                    $text = $textMap[$reward->status] ?? $reward->status;
                    return '<span class="badge badge-light-' . $color . '">' . $text . '</span>';
                })
                ->addColumn('created_at_formatted', function ($reward) {
                    return $reward->created_at ? $reward->created_at->format('d/m/Y') : '-';
                })
                ->addColumn('claimed_at_formatted', function ($reward) {
                    return $reward->claimed_at ? $reward->claimed_at->format('d/m/Y') : '-';
                })
                ->addColumn('expires_at_formatted', function ($reward) {
                    return $reward->expires_at ? $reward->expires_at->format('d/m/Y') : '-';
                })
                ->addColumn('action', function ($reward) {
                    $actionButtons = '';
                    if ($reward->status === 'pending') {
                        $actionButtons = '<button type="button" class="btn btn-sm btn-icon btn-success" 
                                                onclick="approveReward(' . $reward->id . ')"
                                                title="Approve">
                                            <i class="ki-outline ki-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-icon btn-danger" 
                                                onclick="rejectReward(' . $reward->id . ')"
                                                title="Reject">
                                            <i class="ki-outline ki-cross"></i>
                                        </button>';
                    }
                    return '<div class="d-flex gap-2 justify-content-center">
                                ' . $actionButtons . '
                                <button type="button" class="btn btn-sm btn-icon btn-primary" 
                                        onclick="viewRewardDetails(' . $reward->id . ')"
                                        title="Detail">
                                    <i class="ki-outline ki-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-danger" 
                                        onclick="deleteReward(' . $reward->id . ')"
                                        title="Hapus">
                                    <i class="ki-outline ki-trash"></i>
                                </button>
                            </div>';
                })
                ->rawColumns(['user_name', 'reward_type_badge', 'reward_value_formatted', 'status_badge', 'action'])
                ->orderColumn('created_at', 'created_at $1')
                ->make(true);
        } catch (\Exception $e) {
            Log::error('Failed to get admin rewards: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data reward'
            ], 500);
        }
    }

    public function getAdminRewardDetails($id)
    {
        try {
            $reward = \App\Models\ReferralReward::with([
                'user',
                'referralRelationship.referrer',
                'referralRelationship.referred'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $reward
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get reward details: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail reward'
            ], 500);
        }
    }

    public function getAdminActivities(Request $request)
    {
        try {
            $query = \App\Models\ReferralActivity::with(['user', 'referralRelationship'])->select('referral_activities.*');

            return DataTables::of($query)
                ->filter(function ($query) use ($request) {
                    // Activity type filter
                    if (request()->has('activity_type') && !empty(request('activity_type'))) {
                        $query->where('activity_type', request('activity_type'));
                    }

                    // Date filters
                    if (request()->has('start_date') && !empty(request('start_date'))) {
                        $query->whereDate('created_at', '>=', request('start_date'));
                    }

                    if (request()->has('end_date') && !empty(request('end_date'))) {
                        $query->whereDate('created_at', '<=', request('end_date'));
                    }

                    // Custom search filter (from searchInput)
                    if (request()->has('search') && !empty(request('search'))) {
                        $searchValue = request('search');
                        $query->where(function ($q) use ($searchValue) {
                            $q->where('referral_code', 'like', "%{$searchValue}%")
                                ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                                    $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                        ->orWhere('phone', 'like', "%{$searchValue}%")
                                        ->orWhere('email', 'like', "%{$searchValue}%");
                                });
                        });
                    }

                    // DataTables default search functionality
                    if (request()->has('search') && isset(request('search')['value']) && !empty(request('search')['value'])) {
                        $searchValue = request('search')['value'];
                        $query->where(function ($q) use ($searchValue) {
                            $q->where('referral_code', 'like', "%{$searchValue}%")
                                ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                                    $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                        ->orWhere('phone', 'like', "%{$searchValue}%")
                                        ->orWhere('email', 'like', "%{$searchValue}%");
                                });
                        });
                    }
                })
                ->addIndexColumn()
                ->addColumn('user_name', function ($activity) {
                    if (!$activity->user) return 'Unknown';
                    return '<div class="d-flex align-items-center">
                                <div class="symbol symbol-40px me-3">
                                    <div class="symbol-label bg-light-primary">
                                        <i class="ki-outline ki-user fs-6"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-bold">' . ($activity->user->full_name ?? $activity->user->name ?? 'User #' . $activity->user->id) . '</div>
                                    <div class="text-muted fs-7">' . ($activity->user->phone ?? '') . '</div>
                                </div>
                            </div>';
                })
                ->addColumn('activity_type_badge', function ($activity) {
                    $colorMap = [
                        'code_generated' => 'primary',
                        'code_shared' => 'info',
                        'referral_used' => 'success',
                        'reward_claimed' => 'warning',
                        'code_activated' => 'success',
                        'code_deactivated' => 'danger',
                        'reward_given' => 'warning'
                    ];
                    $textMap = [
                        'code_generated' => 'Kode Dibuat',
                        'code_shared' => 'Kode Dibagikan',
                        'referral_used' => 'Referral Digunakan',
                        'reward_claimed' => 'Reward Diklaim',
                        'code_activated' => 'Kode Diaktifkan',
                        'code_deactivated' => 'Kode Dinonaktifkan',
                        'reward_given' => 'Reward Diberikan'
                    ];
                    $color = $colorMap[$activity->activity_type] ?? 'secondary';
                    $text = $textMap[$activity->activity_type] ?? $activity->activity_type;
                    return '<span class="badge badge-light-' . $color . '">' . $text . '</span>';
                })
                ->addColumn('referral_code_badge', function ($activity) {
                    return $activity->referral_code ? '<span class="badge badge-light-info">' . $activity->referral_code . '</span>' : '-';
                })
                ->addColumn('description', function ($activity) {
                    $descMap = [
                        'code_generated' => 'User membuat kode referral baru',
                        'code_shared' => 'User membagikan kode referral',
                        'referral_used' => 'Kode referral digunakan untuk registrasi',
                        'reward_claimed' => 'User mengklaim reward',
                        'code_activated' => 'Kode referral diaktifkan',
                        'code_deactivated' => 'Kode referral dinonaktifkan',
                        'reward_given' => 'Reward diberikan kepada user'
                    ];
                    $description = $descMap[$activity->activity_type] ?? 'Aktivitas referral';
                    $metadata = '';
                    if ($activity->metadata) {
                        if (is_array($activity->metadata)) {
                            $metadata = '<div class="text-muted fs-7">' . implode(', ', array_map(function ($k, $v) {
                                return $k . ': ' . $v;
                            }, array_keys($activity->metadata), $activity->metadata)) . '</div>';
                        } else {
                            $metadata = '<div class="text-muted fs-7">' . $activity->metadata . '</div>';
                        }
                    }
                    return '<div class="fw-bold">' . $description . '</div>' . $metadata;
                })
                ->addColumn('ip_address', function ($activity) {
                    return $activity->ip_address ? '<span class="text-muted fs-7">' . $activity->ip_address . '</span>' : '-';
                })
                ->addColumn('created_at_formatted', function ($activity) {
                    if (!$activity->created_at) return '-';
                    return '<div class="fw-bold">' . $activity->created_at->format('d/m/Y') . '</div>
                            <div class="text-muted fs-7">' . $activity->created_at->format('H:i:s') . '</div>';
                })
                ->addColumn('action', function ($activity) {
                    return '<div class="d-flex gap-2 justify-content-center">
                                <button type="button" class="btn btn-sm btn-icon btn-primary" 
                                        onclick="viewActivityDetails(' . $activity->id . ')"
                                        title="Detail">
                                    <i class="ki-outline ki-eye"></i>
                                </button>
                            </div>';
                })
                ->rawColumns(['user_name', 'activity_type_badge', 'referral_code_badge', 'description', 'ip_address', 'created_at_formatted', 'action'])
                ->orderColumn('created_at', 'created_at $1')
                ->make(true);
        } catch (\Exception $e) {
            Log::error('Failed to get admin activities: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data aktivitas'
            ], 500);
        }
    }

    public function getAdminActivityDetails($id)
    {
        try {
            $activity = \App\Models\ReferralActivity::with([
                'user',
                'referralRelationship.referrer',
                'referralRelationship.referred'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $activity
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get activity details: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail aktivitas'
            ], 500);
        }
    }


    public function approveReward(Request $request, $id)
    {
        try {
            $reward = \App\Models\ReferralReward::findOrFail($id);
            $reward->status = 'claimed';
            $reward->claimed_at = now();
            $reward->save();

            return response()->json([
                'success' => true,
                'message' => 'Reward berhasil disetujui'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to approve reward: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyetujui reward'
            ], 500);
        }
    }

    public function rejectReward(Request $request, $id)
    {
        try {
            $reward = \App\Models\ReferralReward::findOrFail($id);
            $reward->status = 'rejected';
            $reward->save();

            return response()->json([
                'success' => true,
                'message' => 'Reward berhasil ditolak'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to reject reward: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menolak reward'
            ], 500);
        }
    }

    public function updateSettings(Request $request)
    {
        try {
            $request->validate([
                'referral_reward_points' => 'required|integer|min:0',
                'referral_code_expiry_days' => 'required|integer|min:1',
                'referral_reward_expiry_days' => 'required|integer|min:1',
            ]);

            // Update settings in database or config
            // This is a placeholder - implement based on your settings system

            return response()->json([
                'success' => true,
                'message' => 'Pengaturan referral berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update referral settings: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui pengaturan'
            ], 500);
        }
    }

    public function getAdminSettings()
    {
        try {
            $settings = [
                'referral_valid_condition' => \App\Models\Settings::get('referral_valid_condition', 'formulir'),
                'referral_reward_amount' => (int) \App\Models\Settings::get('referral_reward_amount', 100000),
                'referral_reward_points' => (int) \App\Models\Settings::get('referral_reward_points', 100000), // Default 100k points
                'default_reward_type' => \App\Models\Settings::get('default_reward_type', 'points'), // Default points
                // 'reward_expiry_days' => (int) \App\Models\Settings::get('referral_reward_expiry_days', 90), // Deprecated per user request
                'code_format' => \App\Models\Settings::get('referral_code_format', 'REF{6}'),
                'code_expiry_days' => (int) \App\Models\Settings::get('referral_code_expiry_days', 0), // Default 0 (no expiry)
                'auto_generate_code' => filter_var(\App\Models\Settings::get('referral_auto_generate_code', false), FILTER_VALIDATE_BOOLEAN), // Default false
                'auto_generate_code' => filter_var(\App\Models\Settings::get('referral_auto_generate_code', false), FILTER_VALIDATE_BOOLEAN), // Default false
            ];

            return response()->json([
                'success' => true,
                'data' => $settings
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get admin settings: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil pengaturan'
            ], 500);
        }
    }

    public function syncRewards(Request $request)
    {
        try {
            $validated = $request->validate([
                'mode' => 'required|in:default,delete,expire'
            ]);

            $params = [];
            if ($validated['mode'] === 'delete') {
                $params['--delete-old'] = true;
            } elseif ($validated['mode'] === 'expire') {
                $params['--expire-old'] = true;
            }

            \Illuminate\Support\Facades\Artisan::call('referral:sync-rewards-valid', $params);
            $output = \Illuminate\Support\Facades\Artisan::output();

            return response()->json([
                'success' => true,
                'message' => 'Sinkronisasi berhasil dijalankan.',
                'output' => $output
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to sync rewards: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menjalankan sinkronisasi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateAdminSettings(Request $request)
    {
        try {
            $request->merge([
                'auto_generate_code' => filter_var($request->auto_generate_code, FILTER_VALIDATE_BOOLEAN)
            ]);

            $request->validate([
                'referral_valid_condition' => 'required|string|in:formulir,term',
                'referral_reward_amount' => 'required|integer|min:0',
                'referral_reward_points' => 'required|integer|min:0',
                'default_reward_type' => 'required|string|in:points,discount,cashback',
                // 'reward_expiry_days' => 'required|integer|min:1',
                'code_format' => 'required|string',
                'code_expiry_days' => 'required|integer|min:0', // Allow 0
                'auto_generate_code' => 'boolean',
            ]);

            // Save settings to database
            \App\Models\Settings::set('referral_valid_condition', $request->referral_valid_condition, 'string', 'referral', 'Syarat valid referral (formulir/term)');
            \App\Models\Settings::set('referral_reward_amount', $request->referral_reward_amount, 'number', 'referral', 'Nominal cashback reward valid');
            \App\Models\Settings::set('referral_reward_points', $request->referral_reward_points, 'number', 'referral', 'Jumlah points reward');
            \App\Models\Settings::set('default_reward_type', $request->default_reward_type, 'string', 'referral', 'Tipe reward default');
            // \App\Models\Settings::set('referral_reward_expiry_days', $request->reward_expiry_days, 'number', 'referral', 'Expiry reward (hari)');
            \App\Models\Settings::set('referral_code_format', $request->code_format, 'string', 'referral', 'Format kode referral');
            \App\Models\Settings::set('referral_code_expiry_days', $request->code_expiry_days, 'number', 'referral', 'Expiry kode (hari)');
            \App\Models\Settings::set('referral_auto_generate_code', $request->boolean('auto_generate_code'), 'boolean', 'referral', 'Auto generate code');

            return response()->json([
                'success' => true,
                'message' => 'Pengaturan berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update admin settings: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui pengaturan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function resetAdminSettings()
    {
        try {
            // Reset to default values
            \App\Models\Settings::set('referral_valid_condition', 'formulir', 'string', 'referral');
            \App\Models\Settings::set('referral_reward_amount', 100000, 'number', 'referral');
            \App\Models\Settings::set('referral_reward_points', 100000, 'number', 'referral');
            \App\Models\Settings::set('default_reward_type', 'points', 'string', 'referral');
            // \App\Models\Settings::set('referral_reward_expiry_days', 90, 'number', 'referral');
            \App\Models\Settings::set('referral_code_format', 'REF{6}', 'string', 'referral');
            \App\Models\Settings::set('referral_code_expiry_days', 0, 'number', 'referral');
            \App\Models\Settings::set('referral_auto_generate_code', false, 'boolean', 'referral');
            \App\Models\Settings::set('referral_auto_generate_code', false, 'boolean', 'referral');

            return response()->json([
                'success' => true,
                'message' => 'Pengaturan berhasil direset ke default'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to reset admin settings: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mereset pengaturan'
            ], 500);
        }
    }

    /**
     * Export referral codes data
     */
    public function exportCodes(Request $request)
    {
        try {
            $filters = [
                'status' => $request->get('status'),
                'search' => $request->get('search'),
                'start_date' => $request->get('start_date'),
                'end_date' => $request->get('end_date'),
                'format' => $request->get('format', 'csv')
            ];

            $filePath = $this->exportReferralCodes($filters);

            // Return file download response
            return response()->download($filePath)->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Failed to export referral codes: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Apply filters to referral codes query
     */
    private function applyReferralCodeFilters($query, array $filters = [])
    {
        // Apply status filter
        if (!empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        // Apply search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('referral_code', 'like', '%' . $searchTerm . '%')
                    ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
                        $userQuery->where('full_name', 'like', '%' . $searchTerm . '%')
                            ->orWhere('name', 'like', '%' . $searchTerm . '%')
                            ->orWhere('phone', 'like', '%' . $searchTerm . '%')
                            ->orWhere('email', 'like', '%' . $searchTerm . '%');
                    });
            });
        }

        // Apply date filters
        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        return $query;
    }

    /**
     * Export referral codes to file
     */
    private function exportReferralCodes(array $filters = []): string
    {
        $query = \App\Models\UserReferralCode::with('user');

        // Apply the same filters as the API
        $query = $this->applyReferralCodeFilters($query, $filters);

        $codes = $query->orderBy('created_at', 'desc')->get();

        $filename = 'referral_codes_export_' . date('Y-m-d_H-i-s') . '.csv';
        $filepath = storage_path('app/exports/' . $filename);

        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        $file = fopen($filepath, 'w');

        // Write CSV headers
        fputcsv($file, [
            'ID',
            'Kode Referral',
            'Nama Pemilik',
            'Phone Pemilik',
            'Email Pemilik',
            'Status',
            'Tanggal Dibuat',
            'Tanggal Expired',
            'Total Digunakan',
            'Tanggal Diperbarui'
        ]);

        // Write referral codes data
        foreach ($codes as $code) {
            // Calculate usage count by counting referral relationships
            $usageCount = \App\Models\ReferralRelationship::where('referral_code_used', $code->referral_code)->count();

            fputcsv($file, [
                $code->id,
                $code->referral_code,
                $code->user ? ($code->user->full_name ?? $code->user->name ?? 'Unknown') : 'Unknown',
                $code->user ? $code->user->phone : '',
                $code->user ? $code->user->email : '',
                $code->is_active ? 'Aktif' : 'Tidak Aktif',
                $code->created_at->format('Y-m-d H:i:s'),
                $code->expires_at ? $code->expires_at->format('Y-m-d H:i:s') : 'Tidak ada',
                $usageCount,
                $code->updated_at->format('Y-m-d H:i:s')
            ]);
        }

        fclose($file);

        return $filepath;
    }

    /**
     * Get user referral code (Admin)
     */
    public function getUserReferralCode($id): JsonResponse
    {
        try {
            $user = \App\Models\User::findOrFail($id);

            // Get active referral code
            $activeCode = $user->getActiveReferralCode();

            if (!$activeCode) {
                // Try to generate if doesn't exist
                try {
                    $activeCode = $this->referralService->generateReferralCode($user->id);
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User belum memiliki kode referral dan gagal membuat kode baru',
                        'code' => null
                    ], 200);
                }
            }

            return response()->json([
                'success' => true,
                'code' => $activeCode,
                'message' => 'Kode referral ditemukan'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get user referral code: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil kode referral user',
                'code' => null
            ], 500);
        }
    }

    /**
     * Create referral relationship manually (Admin)
     */
    public function createRelationship(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'referrer_id' => 'required|integer|exists:users,id',
                'referred_id' => 'required|integer|exists:users,id',
                'referral_code_used' => 'nullable|string',
                'status' => 'nullable|string|in:pending,completed,cancelled',
                'reward_status' => 'nullable|string|in:pending,given,expired'
            ]);

            // Check if relationship already exists
            $existing = \App\Models\ReferralRelationship::where('referrer_id', $request->referrer_id)
                ->where('referred_id', $request->referred_id)
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Relasi referral sudah ada antara kedua user ini'
                ], 400);
            }

            // Check if user is trying to refer themselves
            if ($request->referrer_id === $request->referred_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak dapat mereferensikan dirinya sendiri'
                ], 400);
            }

            // Get referrer user
            $referrer = \App\Models\User::findOrFail($request->referrer_id);

            // Auto-get referral code from referrer if not provided
            $normalizedCode = null;
            $referralCodeProvided = $request->has('referral_code_used') &&
                !empty(trim($request->referral_code_used ?? ''));

            if ($referralCodeProvided) {
                $normalizedCode = strtoupper(trim($request->referral_code_used));
            } else {
                // Get active referral code from referrer
                $activeCode = $referrer->getActiveReferralCode();

                if (!$activeCode) {
                    // Try to generate referral code for referrer
                    try {
                        $activeCode = $this->referralService->generateReferralCode($referrer->id);
                    } catch (\Exception $e) {
                        Log::error('Failed to generate referral code for referrer: ' . $e->getMessage(), [
                            'referrer_id' => $referrer->id,
                            'exception' => $e
                        ]);
                        return response()->json([
                            'success' => false,
                            'message' => 'User referrer belum memiliki kode referral dan gagal membuat kode baru. Silakan generate kode referral terlebih dahulu untuk user ini.'
                        ], 400);
                    }
                }

                $normalizedCode = $activeCode;
            }

            // Ensure code is normalized (validateReferralCode will also normalize, but we ensure consistency)
            $normalizedCode = strtoupper(trim($normalizedCode));

            // Validate referral code exists and is valid using service
            $codeOwner = $this->referralService->validateReferralCode($normalizedCode);

            if (!$codeOwner || $codeOwner->id != $request->referrer_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode referral tidak ditemukan, tidak aktif, sudah expired, atau tidak dimiliki oleh referrer'
                ], 400);
            }

            $relationship = \App\Models\ReferralRelationship::create([
                'referrer_id' => $request->referrer_id,
                'referred_id' => $request->referred_id,
                'referral_code_used' => $normalizedCode,
                'status' => $request->status ?? 'completed',
                'reward_status' => $request->reward_status ?? 'pending',
                'completed_at' => $request->status === 'completed' ? now() : null
            ]);

            // Reward 100k untuk referrer jika referred sudah bayar formulir (atau nanti saat bayar via webhook)
            if ($relationship->status === 'completed') {
                $this->referralService->createRewardForValidStudent($relationship->referred_id);
            }

            // Log activity
            \App\Models\ReferralActivity::log(
                $request->referrer_id,
                \App\Models\ReferralActivity::TYPE_REFERRAL_USED,
                $normalizedCode,
                $relationship->id,
                ['referred_user_id' => $request->referred_id, 'created_by_admin' => true]
            );

            return response()->json([
                'success' => true,
                'message' => 'Relasi referral berhasil dibuat',
                'data' => $relationship
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Failed to create relationship: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat relasi referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete referral relationship (Admin)
     */
    public function deleteRelationship($id): JsonResponse
    {
        try {
            $relationship = \App\Models\ReferralRelationship::findOrFail($id);

            // Delete related rewards
            $relationship->rewards()->delete();

            // Delete related activities
            $relationship->activities()->delete();

            // Delete relationship
            $relationship->delete();

            return response()->json([
                'success' => true,
                'message' => 'Relasi referral berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete relationship: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus relasi referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create referral code manually (Admin)
     */
    public function createCode(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'user_id' => 'required|integer|exists:users,id',
                'referral_code' => 'nullable|string|max:20',
                'is_active' => 'nullable|boolean',
                'expires_at' => 'nullable|date'
            ]);

            $user = \App\Models\User::findOrFail($request->user_id);

            // Generate code if not provided
            $code = $request->referral_code;
            if (!$code) {
                do {
                    $code = 'REF' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
                } while (\App\Models\UserReferralCode::where('referral_code', $code)->exists());
            } else {
                $code = strtoupper(trim($code));
                // Validate code format
                if (!preg_match('/^REF\d{6}$/', $code)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Format kode referral tidak valid. Format yang benar: REF123456'
                    ], 400);
                }
                // Check if code already exists (case-insensitive check)
                if (\App\Models\UserReferralCode::where('referral_code', $code)->exists()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kode referral sudah digunakan'
                    ], 400);
                }
            }

            $referralCode = \App\Models\UserReferralCode::create([
                'user_id' => $request->user_id,
                'referral_code' => $code,
                'is_active' => $request->is_active ?? true,
                'expires_at' => $request->expires_at ? \Carbon\Carbon::parse($request->expires_at) : null
            ]);

            // Log activity
            \App\Models\ReferralActivity::log(
                $request->user_id,
                \App\Models\ReferralActivity::TYPE_CODE_GENERATED,
                $code,
                null,
                ['auto_generated' => false, 'created_by_admin' => true]
            );

            return response()->json([
                'success' => true,
                'message' => 'Kode referral berhasil dibuat',
                'data' => $referralCode
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Failed to create code: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat kode referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete referral code (Admin)
     */
    public function deleteCode($id): JsonResponse
    {
        try {
            $code = \App\Models\UserReferralCode::findOrFail($id);

            // Check if code is being used in relationships
            $usageCount = \App\Models\ReferralRelationship::where('referral_code_used', $code->referral_code)->count();

            if ($usageCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode referral tidak dapat dihapus karena sudah digunakan (' . $usageCount . ' kali)'
                ], 400);
            }

            // Delete related activities
            \App\Models\ReferralActivity::where('referral_code', $code->referral_code)->delete();

            // Delete code
            $code->delete();

            return response()->json([
                'success' => true,
                'message' => 'Kode referral berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete code: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kode referral: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete reward (Admin)
     */
    public function deleteReward($id): JsonResponse
    {
        try {
            $reward = \App\Models\ReferralReward::findOrFail($id);

            // Delete reward
            $reward->delete();

            return response()->json([
                'success' => true,
                'message' => 'Reward berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete reward: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus reward: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Export relationships to Excel (Admin)
     */
    public function exportRelationships(Request $request)
    {
        try {
            $query = \App\Models\ReferralRelationship::with(['referrer', 'referred'])
                ->select('referral_relationships.*');

            // Status filter
            if ($request->has('status') && !empty($request->status)) {
                $query->where('status', $request->status);
            }

            // Date filters
            if ($request->has('start_date') && !empty($request->start_date)) {
                $query->whereDate('referral_relationships.created_at', '>=', $request->start_date);
            }
            if ($request->has('end_date') && !empty($request->end_date)) {
                $query->whereDate('referral_relationships.created_at', '<=', $request->end_date);
            }

            // Search filter
            if ($request->has('custom_search') && !empty($request->custom_search)) {
                $searchValue = $request->custom_search;
                $query->where(function ($q) use ($searchValue) {
                    $q->where('referral_code_used', 'like', "%{$searchValue}%")
                        ->orWhereHas('referrer', function ($userQuery) use ($searchValue) {
                            $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                ->orWhere('phone', 'like', "%{$searchValue}%")
                                ->orWhere('email', 'like', "%{$searchValue}%");
                        })
                        ->orWhereHas('referred', function ($userQuery) use ($searchValue) {
                            $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                ->orWhere('phone', 'like', "%{$searchValue}%")
                                ->orWhere('email', 'like', "%{$searchValue}%");
                        });
                });
            }

            $relationships = $query->orderBy('referral_relationships.created_at', 'desc')->get();

            $statusMap = ['completed' => 'Berhasil', 'pending' => 'Pending', 'cancelled' => 'Dibatalkan'];

            // ─── Spreadsheet ──────────────────────────────────────────────
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

            // ─── Sheet 1: Data ────────────────────────────────────────────
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Relasi');

            // Active filter info row
            $filterInfo = 'Filter: ';
            $filterParts = [];
            if ($request->status) $filterParts[] = 'Status=' . ($statusMap[$request->status] ?? $request->status);
            if ($request->custom_search) $filterParts[] = 'Pencarian="' . $request->custom_search . '"';
            if ($request->start_date) $filterParts[] = 'Dari=' . $request->start_date;
            if ($request->end_date) $filterParts[] = 'Sampai=' . $request->end_date;
            $filterInfo .= count($filterParts) ? implode(', ', $filterParts) : 'Semua data';

            $sheet->setCellValue('A1', $filterInfo);
            $sheet->mergeCells('A1:G1');
            $sheet->getStyle('A1')->getFont()->setItalic(true)->setSize(9);
            $sheet->getStyle('A1')->getFont()->getColor()->setARGB('FF666666');

            // Tanggal export
            $sheet->setCellValue('A2', 'Diekspor pada: ' . now()->format('d/m/Y H:i:s'));
            $sheet->mergeCells('A2:G2');
            $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);
            $sheet->getStyle('A2')->getFont()->getColor()->setARGB('FF666666');

            // Header row (row 3)
            $headers = [
                'A' => 'No',
                'B' => 'Pemilik Referral',
                'C' => 'No HP Pemilik',
                'D' => 'Penerima Referral',
                'E' => 'No HP Penerima',
                'F' => 'Kode Digunakan',
                'G' => 'Status',
                'H' => 'Tanggal Dibuat',
            ];

            $headerStyle = [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1B5E20'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ];

            foreach ($headers as $col => $label) {
                $sheet->setCellValue($col . '3', $label);
                $sheet->getStyle($col . '3')->applyFromArray($headerStyle);
            }
            $sheet->getRowDimension(3)->setRowHeight(22);

            // Data rows (start at row 4)
            $phoneFormat = \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING;

            foreach ($relationships as $index => $rel) {
                $row = $index + 4;

                $referrerName = $rel->referrer ? ($rel->referrer->full_name ?? $rel->referrer->name ?? 'User #' . $rel->referrer->id) : 'Unknown';
                $referrerPhone = $rel->referrer ? ($rel->referrer->phone ?? '-') : '-';
                $referredName = $rel->referred ? ($rel->referred->full_name ?? $rel->referred->name ?? 'User #' . $rel->referred->id) : 'Unknown';
                $referredPhone = $rel->referred ? ($rel->referred->phone ?? '-') : '-';

                $sheet->setCellValue('A' . $row, $index + 1);
                $sheet->setCellValue('B' . $row, $referrerName);
                // Force phone as text to prevent scientific notation
                $sheet->setCellValueExplicit('C' . $row, $referrerPhone, $phoneFormat);
                $sheet->setCellValue('D' . $row, $referredName);
                $sheet->setCellValueExplicit('E' . $row, $referredPhone, $phoneFormat);
                $sheet->setCellValue('F' . $row, strtoupper($rel->referral_code_used));
                $sheet->setCellValue('G' . $row, $statusMap[$rel->status] ?? $rel->status);
                $sheet->setCellValue('H' . $row, $rel->created_at ? $rel->created_at->format('d/m/Y H:i') : '-');

                // Stripe rows
                if ($index % 2 === 0) {
                    $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF1F8E9');
                }
            }

            // Auto-size columns
            foreach (array_keys($headers) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // ─── Sheet 2: Ringkasan ───────────────────────────────────────
            $sumSheet = $spreadsheet->createSheet();
            $sumSheet->setTitle('Ringkasan');

            $total     = $relationships->count();
            $berhasil  = $relationships->where('status', 'completed')->count();
            $pending   = $relationships->where('status', 'pending')->count();
            $batal     = $relationships->where('status', 'cancelled')->count();

            $titleStyle = [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF1B5E20']],
            ];
            $labelStyle = ['font' => ['bold' => true]];
            $subLabelStyle = [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF388E3C']],
            ];

            $sumSheet->setCellValue('A1', 'Ringkasan Relasi Referral');
            $sumSheet->getStyle('A1')->applyFromArray($titleStyle);
            $sumSheet->mergeCells('A1:B1');

            $sumSheet->setCellValue('A2', 'Diekspor pada');
            $sumSheet->setCellValue('B2', now()->format('d/m/Y H:i:s'));
            $sumSheet->getStyle('A2')->applyFromArray($labelStyle);

            if (count($filterParts)) {
                $sumSheet->setCellValue('A3', 'Filter Aktif');
                $sumSheet->setCellValue('B3', implode(', ', $filterParts));
                $sumSheet->getStyle('A3')->applyFromArray($labelStyle);
            }

            // Summary table header
            $sumSheet->setCellValue('A5', 'Keterangan');
            $sumSheet->setCellValue('B5', 'Jumlah');
            $sumSheet->getStyle('A5:B5')->applyFromArray($subLabelStyle);

            $summaryRows = [
                6 => ['Total Relasi',   $total],
                7 => ['Berhasil',       $berhasil],
                8 => ['Pending',        $pending],
                9 => ['Dibatalkan',     $batal],
            ];

            $colorMap = [6 => 'FF1565C0', 7 => 'FF2E7D32', 8 => 'FFF57F17', 9 => 'FFC62828'];

            foreach ($summaryRows as $r => [$label, $count]) {
                $sumSheet->setCellValue('A' . $r, $label);
                $sumSheet->setCellValue('B' . $r, $count);
                $sumSheet->getStyle('B' . $r)->getFont()->setBold(true)->setSize(12);
                $sumSheet->getStyle('B' . $r)->getFont()->getColor()->setARGB($colorMap[$r]);
                $sumSheet->getStyle('A' . $r . ':B' . $r)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF9FBE7');
            }

            $sumSheet->getColumnDimension('A')->setWidth(25);
            $sumSheet->getColumnDimension('B')->setWidth(15);

            // Set active sheet back to data sheet
            $spreadsheet->setActiveSheetIndex(0);

            // ─── Stream ───────────────────────────────────────────────────
            $filename = 'relasi-referral-' . now()->format('Ymd_His') . '.xlsx';
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

            return response()->streamDownload(function () use ($writer) {
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export relationships: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengekspor data: ' . $e->getMessage());
        }
    }

    private function getAdminStatsData()
    {
        return [
            'total_codes' => \App\Models\UserReferralCode::count(),
            'active_codes' => \App\Models\UserReferralCode::where('is_active', true)->count(),
            'total_relationships' => \App\Models\ReferralRelationship::count(),
            'completed_relationships' => \App\Models\ReferralRelationship::where('status', 'completed')->count(),
            'pending_relationships' => \App\Models\ReferralRelationship::where('status', 'pending')->count(),
            'cancelled_relationships' => \App\Models\ReferralRelationship::where('status', 'cancelled')->count(),
            'total_rewards' => \App\Models\ReferralReward::count(),
            'pending_rewards' => \App\Models\ReferralReward::where('status', 'pending')->count(),
            'claimed_rewards' => \App\Models\ReferralReward::where('status', 'claimed')->count(),
            'expired_rewards' => \App\Models\ReferralReward::where('status', 'expired')->count(),
            'total_activities' => \App\Models\ReferralActivity::count(),
            'code_generated' => \App\Models\ReferralActivity::where('activity_type', 'code_generated')->count(),
            'referrals_used' => \App\Models\ReferralActivity::where('activity_type', 'referral_used')->count(),
            'rewards_claimed' => \App\Models\ReferralActivity::where('activity_type', 'reward_claimed')->count(),
            'recent_activities' => \App\Models\ReferralActivity::with('user')
                ->whereHas('user')
                ->latest()
                ->limit(10)
                ->get()
        ];
    }
}
