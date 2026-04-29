<?php

namespace App\Http\Controllers;

use App\Models\Tryout;
use App\Helpers\UserHelper;
use App\Traits\UserTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class TryoutController extends Controller
{
    use UserTrait;

    public function show(Tryout $tryout)
    {
        $user = $this->getCurrentUser();

        $data['tryout'] = $tryout->where('category', 'tryout')
            ->whereHas('exam')
            ->with(['tagihan' => function ($q) {
                $q->where('status', 'settlement');
            }])->get();
        $data['maqra'] = $tryout->where('category', 'maqra')
            ->with(['tagihan' => function ($q) {
                $q->where('status', 'settlement');
            }])->get();

        return view('tryout', ['user' => $user, 'data' => $data, 'page_title' => 'Try Out']);
    }

    public function admin()
    {
        if (request()->ajax()) {
            $tryout = Tryout::query();
            return DataTables::of($tryout)
                ->addIndexColumn()
                ->addColumn('action', function ($tryout) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$tryout->id" data-bs-toggle="modal" data-bs-target="#show-user">Ubah</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$tryout->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Try Out";
        $data['user'] = $this->getCurrentUser();
        return view('admin.tryouts', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = Tryout::where('id', '=', $id)->first();
        echo json_encode($data);
    }

    public function update(Request $request)
    {
        $id             = $request->input('id');
        $title          = $request->input('judul');
        $description    = $request->input('deskripsi');
        $category       = $request->input('kategori');
        $price          = $request->input('harga');

        $require_input = ['judul', 'deskripsi', 'kategori', 'harga'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap");

        $data = [
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'price' => $price,
        ];

        if ($id) Tryout::where('id', $id)->update($data);
        else Tryout::create($data);
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function delete($id)
    {
        Tryout::destroy($id);
        return redirect()->back()->with('success', 'Data berhasil dihapus!');
    }
}
