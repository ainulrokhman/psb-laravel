<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Services\NomorPendaftaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class NomorPendaftaranController extends Controller
{
    private NomorPendaftaranService $nomorPendaftaranService;

    public function __construct(NomorPendaftaranService $nomorPendaftaranService)
    {
        $this->nomorPendaftaranService = $nomorPendaftaranService;
    }

    /**
     * Display the nomor pendaftaran management page
     */
    public function index()
    {
        $data = [
            'page_title' => 'Generate Nomor Pendaftaran',
            'user' => Session::get('user'),
            'jenjangs' => Jenjang::with('jenjangKategori')->get(),
        ];
        return view('admin.nomor-pendaftaran.index', $data);
    }

    /**
     * Generate nomor pendaftaran for existing data
     */
    public function generate(Request $request)
    {
        $jenjangId = $request->input('jenjang_id');

        $results = $this->nomorPendaftaranService->generateForExistingData($jenjangId);

        if ($results['success'] > 0) {
            $message = "Berhasil generate {$results['success']} nomor pendaftaran.";
            if ($results['skipped'] > 0) {
                $message .= " {$results['skipped']} data dilewati.";
            }
            if ($results['failed'] > 0) {
                $message .= " {$results['failed']} data gagal.";
            }
            return redirect()->back()->with('success', $message);
        } else {
            $message = "Tidak ada data yang bisa di-generate.";
            if (!empty($results['errors'])) {
                $message .= " " . implode(' ', array_slice($results['errors'], 0, 3));
            }
            return redirect()->back()->with('error', $message);
        }
    }

    /**
     * Regenerate nomor pendaftaran untuk data yang sudah ada
     */
    public function regenerate(Request $request)
    {
        $jenjangId = $request->input('jenjang_id');

        $results = $this->nomorPendaftaranService->regenerateNomorPendaftaran($jenjangId);

        if ($results['success'] > 0) {
            $message = "Berhasil regenerate {$results['success']} nomor pendaftaran.";
            if ($results['skipped'] > 0) {
                $message .= " {$results['skipped']} data dilewati.";
            }
            if ($results['failed'] > 0) {
                $message .= " {$results['failed']} data gagal.";
            }
            return redirect()->back()->with('success', $message);
        } else {
            $message = "Tidak ada data yang bisa di-regenerate.";
            if (!empty($results['errors'])) {
                $message .= " " . implode(' ', array_slice($results['errors'], 0, 3));
            }
            return redirect()->back()->with('error', $message);
        }
    }
}
