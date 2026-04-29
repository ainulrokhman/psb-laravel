<?php

namespace App\Http\Controllers;

use App\Models\JenjangKategori;
use App\Services\JenjangKategoriService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class JenjangKategoriController extends Controller
{
    private JenjangKategoriService $service;

    public function __construct(JenjangKategoriService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        if (request()->ajax()) {
            $query = JenjangKategori::query();
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    return <<<EOD
                        <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                            <div class="badge text-light bg-primary btn-detail" role="button" data-id="$row->id" data-bs-toggle="modal" data-bs-target="#modal-jk">Ubah</div>
                            <div class="badge text-light bg-danger btn-delete" role="button" data-id="$row->id">Hapus</div>
                        </div>
                    EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = 'Kategori Jenjang';
        $data['user'] = Session::get('user');
        return view('admin.jenjang_kategori', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = JenjangKategori::where('id', '=', $id)->first();
        echo json_encode($data);
    }

    public function save(Request $request)
    {
        $request->validate([
            'kategori' => 'required|string',
        ]);

        $payload = [
            'id' => $request->input('id'),
            'kategori' => $request->input('kategori'),
            'is_active' => $request->input('is_active') == '1' ? 1 : 0,
        ];
        $this->service->save($payload);
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function delete($id)
    {
        $this->service->delete((int) $id);
        return redirect()->back()->with('success', 'Data berhasil dihapus!');
    }
}
