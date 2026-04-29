<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Jenjang;
use App\Models\Tagihan;
use App\Traits\JenjangFilterable;
use App\Helpers\SettingsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller untuk Admin Jenjang
 * 
 * Admin jenjang adalah admin yang hanya bisa mengelola data santri
 * pada jenjang tertentu (assigned_jenjang_id)
 */
class AdminJenjangController extends Controller
{
    use JenjangFilterable;

    /**
     * Dashboard Admin Jenjang
     */
    public function dashboard(Request $request)
    {
        $user = \Illuminate\Support\Facades\Session::get('user');
        
        // Pastikan user ada dan adalah admin jenjang
        if (!$user || !isset($user->assigned_jenjang_id) || $user->assigned_jenjang_id === null) {
            abort(403, 'Anda bukan admin jenjang. Silakan akses dashboard admin biasa.');
        }

        $jenjangId = $user->assigned_jenjang_id;
        $jenjang = Jenjang::with('jenjangKategori')->findOrFail($jenjangId);

        // Statistik santri per jenjang
        $totalSantri = User::whereHas('role', function ($q) {
            $q->where('name', 'Santri');
        })
        ->where('jenjang_id', $jenjangId)
        ->count();

        // Santri berdasarkan jenis kelamin
        $santriByGender = User::whereHas('role', function ($q) {
            $q->where('name', 'Santri');
        })
        ->where('jenjang_id', $jenjangId)
        ->select('jenis_kelamin', DB::raw('count(*) as total'))
        ->groupBy('jenis_kelamin')
        ->pluck('total', 'jenis_kelamin')
        ->toArray();

        // Status pembayaran formulir
        $paidCount = User::whereHas('role', function ($q) {
            $q->where('name', 'Santri');
        })
        ->where('jenjang_id', $jenjangId)
        ->whereHas('tagihans', function ($q) {
            $q->where('item_type', 'formulir')
                ->whereIn('status', ['paid', 'settlement']);
        })
        ->count();

        $unpaidCount = $totalSantri - $paidCount;

        // Total pendapatan formulir
        $totalRevenue = Tagihan::whereHas('user', function ($q) use ($jenjangId) {
            $q->where('jenjang_id', $jenjangId);
        })
        ->where('item_type', 'formulir')
        ->whereIn('status', ['paid', 'settlement'])
        ->sum('amount');

        // Santri terbaru (10 terakhir)
        $recentSantri = User::whereHas('role', function ($q) {
            $q->where('name', 'Santri');
        })
        ->where('jenjang_id', $jenjangId)
        ->with(['kategori:id,kategori', 'tagihans' => function ($q) {
            $q->where('item_type', 'formulir')
                ->select('id', 'user_id', 'status', 'amount');
        }])
        ->orderBy('created_at', 'desc')
        ->limit(10)
        ->get();

        // Progress biodata (persentase yang sudah lengkap)
        // Hitung berdasarkan santri yang sudah punya data lengkap (minimal nik & tempat_lahir)
        $biodataComplete = User::whereHas('role', function ($q) {
            $q->where('name', 'Santri');
        })
        ->where('jenjang_id', $jenjangId)
        ->whereNotNull('nik')
        ->whereNotNull('tempat_lahir')
        ->whereNotNull('tanggal_lahir')
        ->count();

        $biodataProgress = $totalSantri > 0 ? round(($biodataComplete / $totalSantri) * 100, 2) : 0;

        // Grafik pendaftaran per bulan (6 bulan terakhir)
        $monthlyRegistrations = User::whereHas('role', function ($q) {
            $q->where('name', 'Santri');
        })
        ->where('jenjang_id', $jenjangId)
        ->where('created_at', '>=', now()->subMonths(6))
        ->select(
            DB::raw('YEAR(created_at) as year'),
            DB::raw('MONTH(created_at) as month'),
            DB::raw('count(*) as total')
        )
        ->groupBy('year', 'month')
        ->orderBy('year')
        ->orderBy('month')
        ->get()
        ->map(function ($item) {
            return [
                'label' => date('M Y', mktime(0, 0, 0, $item->month, 1, $item->year)),
                'total' => $item->total
            ];
        });

        // Data untuk view
        $data = [
            'user' => $user,
            'page_title' => 'Dashboard ' . $jenjang->jenjang,
            'jenjang' => $jenjang,
            'totalSantri' => $totalSantri,
            'santriByGender' => $santriByGender,
            'paidCount' => $paidCount,
            'unpaidCount' => $unpaidCount,
            'totalRevenue' => $totalRevenue,
            'recentSantri' => $recentSantri,
            'biodataProgress' => $biodataProgress,
            'monthlyRegistrations' => $monthlyRegistrations,
            'appSettings' => SettingsHelper::getAppSettings()
        ];

        return view('admin-jenjang.dashboard', $data);
    }
}
