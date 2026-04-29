<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamOption;
use App\Models\Tryout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\Facades\DataTables;

class ExamController extends Controller
{
    public function show()
    {
        if (request()->ajax()) {
            $form = Exam::query();
            return DataTables::of($form)
                ->addIndexColumn()
                ->addColumn('action', function ($form) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$form->id" data-bs-toggle="modal" data-bs-target="#show-user">Ubah</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$form->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Soal Ujian";
        $data['user'] = Session::get('user');
        $data['tryout'] = Tryout::where('category', 'tryout')->get();
        return view('admin.exam', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $form = Exam::where('id', $id)
            ->with('examOption')
            ->first();
        echo json_encode($form);
    }

    public function update(Request $request)
    {
        $id         = $request->input('id');
        $question   = $request->input('question');
        $category   = $request->input('category');
        $correct    = $request->input('correct');

        $require_input = ['A', 'B', 'C', 'D', 'category', 'correct', 'question'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap");

        $category = explode('-', $category);

        $data = [
            'question' => $question,
            'category' => $category[1],
            'tryout_id' => $category[0],
        ];

        $exam = Exam::updateOrCreate(['id' => $id], $data);

        ExamOption::where('exam_id', $exam->id)->delete();
        $options = ['A', 'B', 'C', 'D'];
        foreach ($options as $value) {
            ExamOption::create([
                'exam_id' => $exam->id,
                'option' => $request->input($value),
                'is_answer' => $correct == $value,
            ]);
        }

        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }
}
