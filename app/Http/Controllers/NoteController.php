<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\JenjangKategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class NoteController extends Controller
{
    public function show()
    {
        if (request()->ajax()) {
            $data = Note::with('jenjang.jenjangKategori');
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('jenjang_name', function ($data) {
                    if ($data->jenjang) {
                        return $data->jenjang->jenjang . ($data->jenjang->jenjangKategori ? ' (' . $data->jenjang->jenjangKategori->kategori . ')' : '');
                    }
                    return '-';
                })
                ->addColumn('action', function ($data) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$data->id" data-bs-toggle="modal" data-bs-target="#show-user">Ubah</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$data->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Surat Pernyataan";
        $data['user'] = Session::get('user');
        $data['jenjang'] = JenjangKategori::active()->with(['jenjang' => function ($query) {
            $query->active();
        }])->get();
        return view('admin.notes', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = Note::where('id', '=', $id)
            ->first();
        echo json_encode($data);
    }

    public function update(Request $request)
    {
        $id             = $request->input('id');
        $pernyataan     = $request->input('pernyataan');
        $category       = $request->input('category');
        $jenjang_id     = $request->input('jenjang_id');

        $require_input = ['pernyataan', 'category'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        $data = [
            'name' => $pernyataan,
            'category' => $category,
            'jenjang_id' => $jenjang_id ?: null,
        ];

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap");

        $id ? Note::where('id', $id)->update($data)
            : Note::create($data);

        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function delete($id)
    {
        Note::destroy($id);
        return redirect()->back()->with('success', 'Data berhasil dihapus!');
    }
}
