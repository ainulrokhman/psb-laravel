<?php

namespace App\Http\Controllers;

use App\Models\Tagihan;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SantriTagihanController extends Controller
{
    /**
     * Daftar semua tagihan milik siswa yang sedang login.
     */
    public function index()
    {
        $user = Session::get('user');

        if (!$user) {
            return redirect()->route('login')->with('error', 'Sesi habis. Silakan login kembali.');
        }

        $tagihans = Tagihan::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(function ($tagihan) {
                return [
                    'id'              => $tagihan->id,
                    'order_id'        => $tagihan->order_id,
                    'item_type'       => $tagihan->item_type,
                    'item_name'       => $tagihan->item_name ?? ucfirst($tagihan->item_type),
                    'amount'          => $tagihan->amount,
                    'admin_fee'       => $tagihan->admin_fee ?? 0,
                    'total_amount'    => $tagihan->amount + ($tagihan->admin_fee ?? 0),
                    'status'          => $tagihan->status,
                    'snap_url'        => $tagihan->snap_url,
                    'snap_token'      => $tagihan->snap_token,
                    'settlement_time' => $tagihan->settlement_time?->format('d M Y H:i'),
                    'created_at'      => $tagihan->created_at->format('d M Y'),
                ];
            });

        // Data term (untuk info outstanding cicilan)
        $term               = Term::where('user_id', $user->id)->first();
        $outstandingAmount  = (int) ($term->outstanding_amount ?? 0);

        // Ringkasan — exclude status dibatalkan & gagal dari total
        // total = tagihan aktif + sisa cicilan yang belum ditagihkan
        $activeTagihans = $tagihans->whereNotIn('status', ['cancel', 'failed', 'expire']);
        $totalAmount    = $activeTagihans->sum('amount') + $outstandingAmount;
        $paidAmount     = $tagihans->whereIn('status', ['paid', 'settlement'])->sum('amount');
        $unpaidAmount   = $tagihans->where('status', 'pending')->sum('amount') + $outstandingAmount;

        return view('santri.tagihan.index', compact(
            'tagihans', 'totalAmount', 'paidAmount', 'unpaidAmount', 'outstandingAmount', 'term'
        ));
    }

    /**
     * Detail tagihan beserta rincian (khusus term).
     */
    public function show($id)
    {
        $user    = Session::get('user');

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Sesi habis.'], 401);
        }

        $tagihan = Tagihan::where('user_id', $user->id)->findOrFail($id);

        $rincian = null;
        if ($tagihan->item_type === 'term') {
            $term    = Term::where('user_id', $user->id)->first();
            $rincian = $term?->rincian;
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'tagihan' => $tagihan,
                'rincian' => $rincian,
            ]
        ]);
    }

    /**
     * Inisiasi pembayaran tagihan.
     * Redirect ke TermController::pay atau ke Midtrans snap URL.
     */
    public function pay(Request $request, $id)
    {
        $user    = Session::get('user');

        if (!$user) {
            return redirect()->route('login')->with('error', 'Sesi habis. Silakan login kembali.');
        }

        $tagihan = Tagihan::where('user_id', $user->id)->findOrFail($id);

        if (in_array($tagihan->status, ['paid', 'settlement'])) {
            return back()->with('error', 'Tagihan ini sudah dibayar.');
        }

        // Jika item_type term → delegasikan ke halaman term siswa
        if ($tagihan->item_type === 'term') {
            return redirect()->route('santri.term.index');
        }

        // Untuk tagihan lain (form, manual) → redirect ke snap URL Midtrans jika ada
        if ($tagihan->snap_url && $tagihan->snap_url !== 'manual-verifycation') {
            return redirect($tagihan->snap_url);
        }

        return back()->with('info', 'Hubungi admin untuk melakukan pembayaran tagihan ini.');
    }
}
