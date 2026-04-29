<?php

namespace App\Http\Controllers;

use App\Services\UserManagementService;
use App\Services\Impl\UserManagementServiceImpl;
use App\Services\ReferralService;
use App\Services\Impl\ReferralServiceImpl;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class StaffDashboardController extends Controller
{
    private UserManagementService $userManagementService;
    private ReferralService $referralService;

    public function __construct()
    {
        $this->userManagementService = new UserManagementServiceImpl();
        $this->referralService = new ReferralServiceImpl();
    }

    /**
     * Show staff dashboard
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        // Get staff-specific referral data only
        $referralStats = $this->referralService->getReferralStats($currentUser->id);
        $referralDashboard = $this->referralService->getReferralDashboard($currentUser->id);

        // Get recent referral activities with payment status and totals
        $historyWithPayment = $this->referralService->getReferralHistoryWithPaymentStatus($currentUser->id, 10);
        $recentActivities = $historyWithPayment['activities'];
        $totalValid = $historyWithPayment['total_valid'];
        $totalTidakValid = $historyWithPayment['total_tidak_valid'];

        // Get settings for dynamic display
        $defaultRewardType = \App\Models\Settings::get('default_reward_type', 'points');
        $validCondition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
        
        // Determine label for payment status
        $paymentStatusLabel = $validCondition === 'term' ? 'Sudah Bayar Daftar Ulang' : 'Sudah Bayar Formulir';
        
        // Determine values based on settings
        if ($defaultRewardType === 'points') {
            $totalReward = $referralStats['total_points_earned'] ?? 0;
            $totalRewardUnit = 'Pts';
            $totalRewardValid = $referralStats['total_reward_valid_points'] ?? 0;
        } else {
            $totalReward = $referralStats['total_cash_earned'] ?? 0;
            $totalRewardUnit = 'Rp';
            $totalRewardValid = $referralStats['total_reward_valid_cash'] ?? 0;
        }

        return view('staff.dashboard', [
            'page_title' => 'Dashboard Staff',
            'user' => $currentUser,
            'referral_stats' => $referralStats,
            'referral_dashboard' => $referralDashboard,
            'recent_activities' => $recentActivities,
            'total_reward' => $totalReward,
            'total_reward_unit' => $totalRewardUnit,
            'total_reward_valid' => $totalRewardValid,
            'payment_status_label' => $paymentStatusLabel,
            'total_valid' => $totalValid,
            'total_tidak_valid' => $totalTidakValid,
        ]);
    }

    /**
     * Show staff referral management
     */
    public function referralManagement()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $referralStats = $this->referralService->getReferralStats($currentUser->id);
        $referralHistory = $this->referralService->getReferralHistory($currentUser->id, 50);

        // Daftar siswa yang menggunakan kode + status valid
        $studentsWithPayment = $this->referralService->getStaffReferralStudentsWithPayment($currentUser->id);

        // Get settings for dynamic display
        $defaultRewardType = \App\Models\Settings::get('default_reward_type', 'points');
        $validCondition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
        
        // Determine label for payment status
        $paymentStatusLabel = $validCondition === 'term' ? 'Sudah Bayar Daftar Ulang' : 'Sudah Bayar Formulir';

        // Determine values based on settings
        if ($defaultRewardType === 'points') {
            $totalReward = $referralStats['total_points_earned'] ?? 0;
            $totalRewardUnit = 'Pts';
            $totalRewardValid = $referralStats['total_reward_valid_points'] ?? 0;
        } else {
            $totalReward = $referralStats['total_cash_earned'] ?? 0;
            $totalRewardUnit = 'Rp';
            $totalRewardValid = $referralStats['total_reward_valid_cash'] ?? 0;
        }

        return view('staff.referral-management', [
            'page_title' => 'Manajemen Referral',
            'user' => $currentUser,
            'referral_stats' => $referralStats,
            'referral_history' => $referralHistory,
            'total_reward' => $totalReward,
            'total_reward_unit' => $totalRewardUnit,
            'total_reward_valid' => $totalRewardValid,
            'payment_status_label' => $paymentStatusLabel,
            'referral_usages' => $studentsWithPayment['usages'],
            'total_valid' => $studentsWithPayment['total_valid'],
            'total_tidak_valid' => $studentsWithPayment['total_tidak_valid'],
        ]);
    }


    /**
     * Show staff reports
     */
    public function reports()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $referralStats = $this->referralService->getReferralStats($currentUser->id);
        $referralHistory = $this->referralService->getReferralHistory($currentUser->id, 100);

        // Get settings for dynamic display
        $defaultRewardType = \App\Models\Settings::get('default_reward_type', 'points');
        $validCondition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
        
        // Determine label for payment status
        $paymentStatusLabel = $validCondition === 'term' ? 'Sudah Bayar Daftar Ulang' : 'Sudah Bayar Formulir';

        // Determine values based on settings
        if ($defaultRewardType === 'points') {
            $totalReward = $referralStats['total_points_earned'] ?? 0;
            $totalRewardUnit = 'Pts';
            $totalRewardValid = $referralStats['total_reward_valid_points'] ?? 0;
        } else {
            $totalReward = $referralStats['total_cash_earned'] ?? 0;
            $totalRewardUnit = 'Rp';
            $totalRewardValid = $referralStats['total_reward_valid_cash'] ?? 0;
        }

        return view('staff.reports', [
            'page_title' => 'Laporan Staff',
            'user' => $currentUser,
            'referral_stats' => $referralStats,
            'referral_history' => $referralHistory,
            'total_reward_valid' => $totalReward,
            'total_reward_unit' => $totalRewardUnit,
            'payment_status_label' => $paymentStatusLabel
        ]);
    }

    /**
     * Show staff profile
     */
    public function profile()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        // Get fresh user data from database
        $user = User::with(['role', 'kategori', 'jenjang'])->find($currentUser->id);
        if (!$user) {
            return redirect('/')->with('error', 'User tidak ditemukan');
        }

        return view('staff.profile', [
            'page_title' => 'Profil Staff',
            'user' => $user
        ]);
    }

    /**
     * Update staff profile
     */
    public function updateProfile(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak'
            ], 403);
        }

        // Validation rules - all fields optional
        $validator = Validator::make($request->all(), [
            'full_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $currentUser->id,
            'email' => 'nullable|email|max:255|unique:users,email,' . $currentUser->id,
            'nik' => 'nullable|string|max:20|unique:users,nik,' . $currentUser->id,
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'tempat_tinggal' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'tempat_lahir' => 'nullable|string|max:255',
            'kewarganegaraan' => 'nullable|in:WNI,WNA',
            'provinsi' => 'nullable|string|max:255',
            'kab_kota' => 'nullable|string|max:255',
            'kecamatan' => 'nullable|string|max:255',
            'kelurahan' => 'nullable|string|max:255',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
        ], [
            'phone.unique' => 'Nomor telepon sudah digunakan',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah digunakan',
            'nik.unique' => 'NIK sudah digunakan',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid',
            'new_password.min' => 'Password baru minimal 6 karakter',
            'new_password.confirmed' => 'Konfirmasi password tidak cocok',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::find($currentUser->id);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ], 404);
            }

            // Check current password if changing password
            if ($request->filled('new_password')) {
                if (!$request->filled('current_password')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Password lama wajib diisi untuk mengubah password'
                    ], 422);
                }

                // Compare password directly without bcrypt
                if ($request->current_password !== $user->pin) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Password lama tidak sesuai'
                    ], 422);
                }
            }

            // Update user data - only update fields that are provided
            if ($request->filled('full_name')) {
                $user->full_name = $request->full_name;
            }
            if ($request->filled('phone')) {
                $user->phone = $request->phone;
            }
            if ($request->filled('email')) {
                $user->email = $request->email;
            }
            if ($request->filled('nik')) {
                $user->nik = $request->nik;
            }
            if ($request->filled('jenis_kelamin')) {
                $user->jenis_kelamin = $request->jenis_kelamin;
            }
            if ($request->filled('tempat_tinggal')) {
                $user->tempat_tinggal = $request->tempat_tinggal;
            }
            if ($request->filled('tanggal_lahir')) {
                $user->tanggal_lahir = $request->tanggal_lahir;
            }
            if ($request->filled('tempat_lahir')) {
                $user->tempat_lahir = $request->tempat_lahir;
            }
            if ($request->filled('kewarganegaraan')) {
                $user->kewarganegaraan = $request->kewarganegaraan;
            }
            if ($request->filled('provinsi')) {
                $user->provinsi = $request->provinsi;
            }
            if ($request->filled('kab_kota')) {
                $user->kab_kota = $request->kab_kota;
            }
            if ($request->filled('kecamatan')) {
                $user->kecamatan = $request->kecamatan;
            }
            if ($request->filled('kelurahan')) {
                $user->kelurahan = $request->kelurahan;
            }

            // Update password if provided (store directly without hashing)
            if ($request->filled('new_password')) {
                $user->pin = $request->new_password;
            }

            $user->save();

            // Update session data
            $updatedUser = User::with(['role', 'kategori', 'jenjang'])->find($user->id);
            Session::put('user', $updatedUser);

            return response()->json([
                'success' => true,
                'message' => 'Profil berhasil diperbarui',
                'user' => $updatedUser
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui profil: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get referral usages data for DataTables
     */
    public function getReferralUsagesData(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $query = $this->referralService->getStaffReferralStudentsWithPaymentQuery($currentUser->id);

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('nama_siswa', function ($row) {
                    return $row->referred->full_name ?? $row->referred->name ?? 'User #' . $row->referred_id;
                })
                ->addColumn('nomor_pendaftaran', function ($row) {
                    return $row->referred->nomorPendaftaran->nomor ?? '-';
                })
                ->addColumn('telepon', function ($row) {
                    return $row->referred->phone ?? '-';
                })
                ->addColumn('status_bayar', function ($row) {
                    $isValid = (bool) $row->is_valid;
                    $badgeClass = $isValid ? 'success' : 'danger';
                    $text = $isValid ? 'Sudah Bayar' : 'Belum Bayar';
                    return '<span class="badge badge-light-' . $badgeClass . '">' . $text . '</span>';
                })
                ->rawColumns(['status_bayar'])
                ->make(true);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get referral history data for DataTables
     */
    public function getReferralHistoryData(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Staff') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $query = $this->referralService->getReferralHistoryQuery($currentUser->id);

            return DataTables::of($query)
                ->editColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-';
                })
                ->addColumn('referred_user_name', function ($row) {
                    return $row->referred->full_name ?? 'N/A';
                })
                ->addColumn('referred_user_phone', function ($row) {
                    return $row->referred->phone ?? 'N/A';
                })
                ->addColumn('reward_amount', function ($row) {
                    $amount = $row->rewards->sum('reward_value');
                    return $amount > 0 ? '<span class="text-success fw-semibold">+' . number_format($amount) . ' pts</span>' : '<span class="text-muted">-</span>';
                })
                ->editColumn('status', function ($row) {
                    $badgeClass = $row->status == 'completed' ? 'success' : 'warning';
                    return '<span class="badge badge-light-' . $badgeClass . '">' . ucfirst($row->status) . '</span>';
                })
                ->rawColumns(['reward_amount', 'status'])
                ->make(true);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
