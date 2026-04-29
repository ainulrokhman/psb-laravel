<?php

namespace App\Http\Controllers;

use App\Models\Jenjang;
use App\Models\JenjangKategori;
use App\Services\JenjangService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class JenjangController extends Controller
{
    private JenjangService $jenjangService;

    public function __construct(JenjangService $jenjangService)
    {
        $this->jenjangService = $jenjangService;
    }

    public function index()
    {
        if (request()->ajax()) {
            $query = Jenjang::with('jenjangKategori');
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('kategori', function (Jenjang $j) {
                    return optional($j->jenjangKategori)->kategori;
                })
                ->addColumn('biaya_formulir', function (Jenjang $j) {
                    if ($j->form_cost !== null) {
                        return '<span class="fw-bold text-success">Rp ' . number_format($j->form_cost, 0, ',', '.') . '</span>';
                    }
                    return '<span class="text-muted fst-italic">Global (Rp ' . number_format($j->effective_form_cost, 0, ',', '.') . ')</span>';
                })
                ->addColumn('action', function ($row) {
                    return <<<EOD
                        <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                            <div class="badge text-light bg-primary btn-detail" role="button" data-id="$row->id" data-bs-toggle="modal" data-bs-target="#modal-jenjang">Ubah</div>
                            <div class="badge text-light bg-danger btn-delete" role="button" data-id="$row->id">Hapus</div>
                        </div>
                    EOD;
                })
                ->rawColumns(['action', 'biaya_formulir'])
                ->make();
        }
        $data['page_title'] = 'Data Jenjang';
        $data['user'] = Session::get('user');
        $data['jenjang_kategori'] = JenjangKategori::all(['id', 'kategori']);
        return view('admin.jenjang', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = Jenjang::where('id', '=', $id)->first();
        echo json_encode($data);
    }

    public function checkTitipAkte(Request $request)
    {
        $id = $request->input('id');
        $jenjang = Jenjang::where('id', '=', $id)->first();

        if ($jenjang) {
            return response()->json([
                'success' => true,
                'titip_akte' => (bool) $jenjang->titip_akte
            ]);
        }

        return response()->json([
            'success' => false,
            'titip_akte' => false
        ]);
    }

    public function save(Request $request)
    {
        $request->validate([
            'jenjang_kategori_id' => 'required|exists:jenjang_kategoris,id',
            'jenjang'             => 'required|string',
            'kode'                => 'nullable|numeric|min:0|max:99',
            'form_cost'           => 'nullable|integer|min:0',
        ]);

        $kode = $request->input('kode');
        if ($kode !== null && $kode !== '') {
            $kode = str_pad((string)$kode, 2, '0', STR_PAD_LEFT);
        } else {
            $kode = null;
        }

        $payload = [
            'id'                          => $request->input('id'),
            'jenjang_kategori_id'         => $request->input('jenjang_kategori_id'),
            'kode'                        => $kode,
            'jenjang'                     => $request->input('jenjang'),
            'form_cost'                   => $request->filled('form_cost') ? (int) $request->input('form_cost') : null,
            'is_active'                   => $request->input('is_active') == '1' ? 1 : 0,
            'titip_akte'                  => $request->input('titip_akte') == '1' ? 1 : 0,
            'du_active'                   => $request->input('du_active') == '1' ? 1 : 0,
            'profile_active'              => $request->input('profile_active') == '1' ? 1 : 0,
            'parent_readiness_form_active' => $request->input('parent_readiness_form_active') == '1' ? 1 : 0,
            'age_grouping_active'         => $request->input('age_grouping_active') == '1' ? 1 : 0,
            'age_grouping_reference_date' => $request->filled('age_grouping_reference_date') ? $request->input('age_grouping_reference_date') : null,
        ];
        $this->jenjangService->save($payload);
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    /**
     * Set (or clear) the registration form cost for a specific jenjang.
     *
     * @param  Request $request  Expects: form_cost (nullable integer ≥ 0)
     * @param  int     $id       Jenjang ID
     */
    public function setFormCost(Request $request, $id)
    {
        $request->validate([
            'form_cost' => 'nullable|integer|min:0',
        ]);

        $jenjang = Jenjang::findOrFail($id);
        $jenjang->update(['form_cost' => $request->form_cost]);

        // R4: Invalidate global settings cache so resolver picks up new value
        \Illuminate\Support\Facades\Cache::forget('setting_form_cost');

        return response()->json([
            'status'    => 'success',
            'message'   => 'Biaya pendaftaran jenjang berhasil diperbarui.',
            'form_cost' => $jenjang->form_cost,
            'effective' => $jenjang->effective_form_cost,
        ]);
    }

    public function delete($id)
    {
        $this->jenjangService->delete((int) $id);
        return redirect()->back()->with('success', 'Data berhasil dihapus!');
    }
}
