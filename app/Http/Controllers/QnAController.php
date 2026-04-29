<?php

namespace App\Http\Controllers;

use App\Models\QnA;
use App\Models\Jenjang;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class QnAController extends Controller
{
    use JenjangFilterable;
    public function show()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        if (request()->ajax()) {
            $qnaQuery = QnA::with('jenjang.jenjangKategori');

            // Filter by jenjang for admin jenjang
            if ($adminJenjangId) {
                $qnaQuery->where('jenjang_id', $adminJenjangId);
            }

            return DataTables::of($qnaQuery)
                ->addIndexColumn()
                ->addColumn('qna', function ($qna) {
                    return <<<EOD
                                <p class="text-gray-700 fw-bold mb-0">Q: $qna->question</p>
                                <p class="text-gray-600 fw-semibold mb-0">A: $qna->answer</p>
                            EOD;
                })
                ->addColumn('jenjang', function ($qna) {
                    if ($qna->jenjang) {
                        $kategori = $qna->jenjang->jenjangKategori ? ' (' . $qna->jenjang->jenjangKategori->kategori . ')' : '';
                        return $qna->jenjang->jenjang . $kategori;
                    }
                    return '-';
                })
                ->addColumn('action', function ($qna) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$qna->id" data-bs-toggle="modal" data-bs-target="#show-user">Ubah</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$qna->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->filterColumn('qna', function ($query, $keyword) {
                    $query->where('question', 'like', '%' . $keyword . '%')
                        ->orWhere('answer', 'like', '%' . $keyword . '%');
                })
                ->orderColumn('qna', function ($query, $order) {
                    // Add custom order logic here
                    $query->orderBy('question', $order);
                })
                ->rawColumns(['action', 'qna'])
                ->make();
        }
        // Filter jenjang_options for admin jenjang
        $jenjangsQuery = Jenjang::select('id', 'jenjang', 'jenjang_kategori_id')
            ->with(['jenjangKategori:id,kategori']);

        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $data['page_title'] = "Tanya Jawab";
        $data['user'] = Session::get('user');
        $data['jenjang_options'] = $jenjangsQuery->get();
        $data['adminJenjangId'] = $adminJenjangId;
        return view('admin.qna', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $qna = QnA::where('id', '=', $id)->first();

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $qna && $qna->jenjang_id != $adminJenjangId) {
            return response()->json(['error' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        echo json_encode($qna);
    }

    public function update(Request $request)
    {
        $adminJenjangId = $this->getAdminJenjangId();
        $id         = $request->input('id');
        $question   = $request->input('question');
        $answer       = $request->input('answer');
        $category    = $request->input('category');
        $jenjang_id  = $request->input('jenjang_id');

        $require_input = ['question', 'answer', 'category'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap");

        // Check access for admin jenjang
        if ($id) {
            $existingQna = QnA::findOrFail($id);
            if ($adminJenjangId && $existingQna->jenjang_id != $adminJenjangId) {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengupdate QnA ini.');
            }
        }

        // For admin jenjang, force jenjang_id to their assigned jenjang
        if ($adminJenjangId) {
            $jenjang_id = $adminJenjangId;
        }

        $form_qna = [
            'question' => $question,
            'answer' => $answer,
            'category' => $category,
            'jenjang_id' => $jenjang_id ?: null,
        ];

        if ($id) QnA::where('id', $id)->update($form_qna);
        else QnA::create($form_qna);
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function delete($id)
    {
        $qna = QnA::findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $qna->jenjang_id != $adminJenjangId) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk menghapus QnA ini.');
        }

        QnA::destroy($id);
        return redirect()->back()->with('success', 'Data Berhasil dihapus!');
    }
}
