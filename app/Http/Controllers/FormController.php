<?php

namespace App\Http\Controllers;

use App\Models\FormOption;
use App\Models\FormQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class FormController extends Controller
{
    public function show()
    {
        if (request()->ajax()) {
            $form = FormQuestion::query();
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
        $data['page_title'] = "Manajemen Formulir";
        $data['user'] = Session::get('user');
        return view('admin.form', $data);
    }

    public function getData(Request $request)
    {
        $id = $request->input('id');
        $form = FormQuestion::where('id', '=', $id)
            ->with('formOption')
            ->first();
        echo json_encode($form);
    }

    public function update(Request $request)
    {
        $id         = $request->input('id');
        $question   = $request->input('question');
        $type       = $request->input('type');
        $options    = $request->input('options');
        $slug       = $request->input('slug');

        $require_input = ['question', 'type', 'slug'];
        $hasOption = ['select', 'checkbox', 'radio'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        $form_question = [
            'question' => $question,
            'type' => $type,
            'slug' => $slug,
        ];

        $data_options = null;
        if (in_array($type, $hasOption)) {
            if ($options[0] == null) $error_msg[] = "Pilihan minimal ada 1";
        }

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap");

        $question = $id ? FormQuestion::where('id', $id)->update($form_question)
            : FormQuestion::create($form_question);

        FormOption::where('form_question_id', $id)->delete();
        if ($options[0] != null) {
            foreach ($options as $option) {
                $data_options[] = [
                    'form_question_id' => $id ?: $question->id,
                    'option' => $option
                ];
            }
            FormOption::insert($data_options);
        }
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function delete($id)
    {
        try {
            // Hapus form options terlebih dahulu
            FormOption::where('form_question_id', $id)->delete();

            // Hapus form question
            FormQuestion::destroy($id);

            return redirect()->back()->with('success', 'Form berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus form: ' . $e->getMessage());
        }
    }
}
