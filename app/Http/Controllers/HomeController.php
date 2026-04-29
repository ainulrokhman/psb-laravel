<?php

namespace App\Http\Controllers;

use App\Models\Jenjang;
use App\Models\User;
use App\Models\Tagihan;
use App\Models\Kategori;
use App\Helpers\SettingsHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Termwind\Components\Dd;

class HomeController extends Controller
{

    public function home(Request $request): RedirectResponse
    {
        if ($request->session()->exists("user")) {
            $user = $request->session()->get('user');

            // Handle case where user is serialized and role relationship might not be loaded
            if (is_object($user) && isset($user->role_id)) {
                // If role relationship is not loaded, load it
                if (!isset($user->role) || !$user->role) {
                    $user = \App\Models\User::with('role')->find($user->id);
                    $request->session()->put('user', $user);
                }
            }

            $role = is_array($user) ? $user['role'] : $user->role;
            $roleName = is_array($role) ? $role['name'] : $role->name;

            // Redirect based on role
            switch ($roleName) {
                case 'Administrator':
                    // Check if admin jenjang
                    if (isset($user->assigned_jenjang_id) && $user->assigned_jenjang_id !== null) {
                        return redirect('/admin-jenjang/dashboard');
                    }
                    return redirect('/dashboard');
                case 'Staff':
                    return redirect('/staff/dashboard');
                case 'Santri':
                case 'Wali':
                default:
                    return redirect('/profile');
            }
        } else {
            return redirect('/login');
        }
    }

    public function dashboard()
    {
        // Redirect admin jenjang ke dashboard mereka
        $user = Session::get('user');
        if ($user && is_object($user) && isset($user->assigned_jenjang_id) && $user->assigned_jenjang_id !== null) {
            return redirect('/admin-jenjang/dashboard');
        }

        // Get all jenjang from database
        $allJenjang = Jenjang::with('jenjangKategori')->get();

        // Get pendaftar count by jenjang (only santri role)
        $pendaftarCounts = User::selectRaw('jenjang_id, COUNT(*) as total')
            ->whereNotNull('jenjang_id')
            ->where('role_id', 2) // Only santri role
            ->groupBy('jenjang_id')
            ->pluck('total', 'jenjang_id')
            ->toArray();

        // Get total pendaftar (only santri role)
        $totalPendaftar = User::whereNotNull('jenjang_id')
            ->where('role_id', 2) // Only santri role
            ->count();

        // Get all kategori from database
        $allKategori = Kategori::all();

        // Get pendaftar count by kategori (only santri role)
        $pendaftarCountsByKategori = User::selectRaw('kategori_id, COUNT(*) as total')
            ->whereNotNull('kategori_id')
            ->where('role_id', 2) // Only santri role
            ->groupBy('kategori_id')
            ->pluck('total', 'kategori_id')
            ->toArray();

        // Combine all kategori with pendaftar count (0 if no pendaftar)
        $pendaftarByKategori = $allKategori->map(function ($kategori) use ($pendaftarCountsByKategori) {
            return [
                'kategori' => $kategori->kategori,
                'value' => $pendaftarCountsByKategori[$kategori->id] ?? 0
            ];
        })->toArray();

        // Combine all jenjang with pendaftar count (0 if no pendaftar)
        $pendaftarByJenjang = $allJenjang->map(function ($jenjang) use ($pendaftarCounts) {
            return [
                'jenjang' => $jenjang->jenjang,
                'kategori' => $jenjang->jenjangKategori->kategori,
                'full_name' => $jenjang->jenjang . ' (' . $jenjang->jenjangKategori->kategori . ')',
                'value' => $pendaftarCounts[$jenjang->id] ?? 0
            ];
        })->toArray();

        // Get detailed payment summary data (only santri role)
        $registeredSantri = User::whereNotNull('jenjang_id')
            ->where('role_id', 2) // Only santri role
            ->count();
        $totalPayments = Tagihan::where('item_type', 'formulir')->count();
        $successfulPayments = Tagihan::where('item_type', 'formulir')
            ->whereIn('status', ['paid', 'settlement'])
            ->count();
        $pendingPayments = Tagihan::where('item_type', 'formulir')->where('status', 'pending')->count();
        $expiredPayments = Tagihan::where('item_type', 'formulir')->where('status', 'expire')->count();
        $unpaidSantri = $registeredSantri - $totalPayments;

        // Get total money collected (from paid and settlement)
        $totalMoneyCollected = Tagihan::where('item_type', 'formulir')
            ->whereIn('status', ['paid', 'settlement'])
            ->sum('amount');
        $totalMoneyPending = Tagihan::where('item_type', 'formulir')->where('status', 'pending')->sum('amount');
        $totalMoneyExpired = Tagihan::where('item_type', 'formulir')->where('status', 'expire')->sum('amount');

        // Create detailed comparison data
        $paymentComparisonData = [
            [
                'category' => 'Sudah Bayar (Lunas)',
                'count' => $successfulPayments,
                'color' => '#28a745',
                'total_amount' => $totalMoneyCollected,
                'description' => 'Santri yang sudah membayar formulir (paid/settlement)'
            ],
            [
                'category' => 'Belum Bayar',
                'count' => $unpaidSantri,
                'color' => '#6c757d',
                'total_amount' => 0,
                'description' => 'Santri yang belum membayar formulir'
            ]
        ];

        // Add pending and expired if they exist
        if ($pendingPayments > 0) {
            $paymentComparisonData[] = [
                'category' => 'Menunggu Pembayaran',
                'count' => $pendingPayments,
                'color' => '#ffc107',
                'total_amount' => $totalMoneyPending,
                'description' => 'Pembayaran sedang diproses'
            ];
        }

        if ($expiredPayments > 0) {
            $paymentComparisonData[] = [
                'category' => 'Pembayaran Kadaluarsa',
                'count' => $expiredPayments,
                'color' => '#dc3545',
                'total_amount' => $totalMoneyExpired,
                'description' => 'Pembayaran sudah kadaluarsa'
            ];
        }

        // Get detailed payment data for tooltip
        $paymentDetails = Tagihan::where('item_type', 'formulir')
            ->selectRaw('status, COUNT(*) as count, SUM(amount) as total_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->toArray();

        // Combine paid and settlement for lunas calculation
        $lunasCount = 0;
        $lunasAmount = 0;
        if (isset($paymentDetails['paid'])) {
            $lunasCount += $paymentDetails['paid']['count'];
            $lunasAmount += $paymentDetails['paid']['total_amount'];
        }
        if (isset($paymentDetails['settlement'])) {
            $lunasCount += $paymentDetails['settlement']['count'];
            $lunasAmount += $paymentDetails['settlement']['total_amount'];
        }

        // Add combined lunas data
        if ($lunasCount > 0) {
            $paymentDetails['lunas'] = [
                'count' => $lunasCount,
                'total_amount' => $lunasAmount
            ];
        }

        // Create payment summary
        $paymentSummary = [
            'total_santri' => $registeredSantri,
            'sudah_bayar' => $successfulPayments, // Already includes paid + settlement
            'belum_bayar' => $registeredSantri - $successfulPayments, // Calculate based on lunas
            'total_uang_terkumpul' => $totalMoneyCollected, // Already includes paid + settlement
            'total_uang_pending' => $totalMoneyPending,
            'total_uang_expired' => $totalMoneyExpired,
            'persentase_bayar' => $registeredSantri > 0 ? round(($successfulPayments / $registeredSantri) * 100, 1) : 0
        ];

        $data['user'] = Session::get('user');
        $data['page_title'] = 'Dashboard';
        $data['pendaftar_by_jenjang'] = $pendaftarByJenjang;
        $data['pendaftar_by_kategori'] = $pendaftarByKategori;
        $data['total_pendaftar'] = $totalPendaftar;
        $data['payment_comparison_data'] = $paymentComparisonData;
        $data['payment_details'] = $paymentDetails;
        $data['registered_santri'] = $registeredSantri;
        $data['payment_summary'] = $paymentSummary;
        $data['app_settings'] = SettingsHelper::getAppSettings();
        return view('admin.dashboard', $data);
    }
}
