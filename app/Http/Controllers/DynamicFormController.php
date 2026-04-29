<?php

namespace App\Http\Controllers;

use App\Helpers\AppHelper;
use App\Models\FormAnswer;
use App\Models\FormQuestion;
use App\Models\User;
use App\Services\WhatsAppBroadcastService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class DynamicFormController extends Controller
{
    private WhatsAppBroadcastService $whatsappBroadcastService;

    public function __construct(WhatsAppBroadcastService $whatsappBroadcastService)
    {
        $this->whatsappBroadcastService = $whatsappBroadcastService;
    }


    public function submitSurvey(Request $request)
    {
        $user = User::where('id', Session::get('user')->id)->first();
        $data = [];

        foreach ($request->input() as $key => $value) {
            if ($key == '_token') continue;
            if ($value) if (is_array($value)) foreach ($value as $item) {
                $data[] = [
                    'user_id' => $user->id,
                    'form_question_id' => $key,
                    'answer' => $item,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            else {
                $data[] = [
                    'user_id' => $user->id,
                    'form_question_id' => $key,
                    'answer' => $value,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
        }

        $questions = array_unique(array_column($data, 'form_question_id'));

        FormAnswer::where('user_id', $user->id)->whereIn('form_question_id', $questions)->delete();
        FormAnswer::insert($data);

        // Send WhatsApp broadcast for survey completion
        try {
            $broadcastResult = $this->whatsappBroadcastService->sendSurveyCompletion($user);
            if (!$broadcastResult['success']) {
                \Log::warning('WhatsApp survey broadcast failed but form submitted', [
                    'user_id' => $user->id,
                    'error' => $broadcastResult['message']
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('WhatsApp survey broadcast exception: ' . $e->getMessage(), [
                'user_id' => $user->id
            ]);
        }

        return redirect()->back()->with('success', 'Formulir Survey berhasil disimpan!');
    }

    public function submitKesiapan(Request $request)
    {
        $user = User::where('id', Session::get('user')->id)->first();
        $data = [];

        foreach ($request->input() as $key => $value) {
            if ($key == '_token') continue;
            if ($value) if (is_array($value)) foreach ($value as $item) {
                $data[] = [
                    'user_id' => $user->id,
                    'form_question_id' => $key,
                    'answer' => $item,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            else {
                $data[] = [
                    'user_id' => $user->id,
                    'form_question_id' => $key,
                    'answer' => $value,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
        }

        $questions = array_unique(array_column($data, 'form_question_id'));

        FormAnswer::where('user_id', $user->id)->whereIn('form_question_id', $questions)->delete();
        FormAnswer::insert($data);

        // No WhatsApp broadcast for kesiapan form
        return redirect()->back()->with('success', 'Formulir Kesiapan berhasil disimpan!');
    }

    public function survey()
    {
        $user = User::where('id', Session::get('user')->id)->with('kategori')->first();
        $form = FormQuestion::where('slug', 'survey')
            ->with(['formOption', 'formAnswer' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->get()->toArray();
        // echo json_encode($form);
        // die;
        $data = [
            'user' => $user,
            'form' => $form,
            'page_title' => 'Formulir Survey'
        ];
        return view('kesiapan', $data);
    }

    public function kesiapan()
    {
        $user = User::where('id', Session::get('user')->id)->with('kategori')->first();
        $form = FormQuestion::where('slug', 'kesiapan')
            ->with(['formOption', 'formAnswer' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->get()->toArray();

        $data = [
            'user' => $user,
            'form' => $form,
            'page_title' => 'Formulir Kesiapan'
        ];
        return view('kesiapan', $data);
    }

    public function adminForm($slug)
    {
        if (request()->ajax()) {
            $data = FormAnswer::with(['user' => function ($q) {
                $q->select(['id', 'full_name']);
            }])
                ->withWhereHas('formQuestion', function ($q) use ($slug) {
                    $q->where('slug', $slug);
                })
                ->groupBy('user_id')
                ->get();
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$row->user_id" data-bs-toggle="modal" data-bs-target="#show-user">Detail</div>
                            </div>
                        EOD;
                })
                ->addColumn('created_at', function ($row) {
                    return $row->created_at->format('d F Y H:i');
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Formulir $slug";
        $data['user'] = Session::get('user');
        return view('admin.kesiapan', $data);
    }

    public function adminFormDetail(Request $request, $slug)
    {
        $user_id = $request->input('id');

        $form = FormQuestion::where('slug', $slug)
            ->with(['formOption', 'formAnswer' => function ($q) use ($user_id) {
                $q->where('user_id', $user_id);
            }])
            ->get()->toArray();

        $results['form'] = "<ol>";
        foreach ($form as $value) {
            $results['form'] .= "<li>" . AppHelper::instance()->buildForm($value, true) . "</li>";
        }
        $results['form'] .= "</ol>";
        $results['user'] = User::where('id', $user_id)->first();
        echo json_encode($results);
    }

    function cbt()
    {
        $form = FormQuestion::where('type', 'radio')
            ->with('formOption')
            ->get()->toArray();
        return view('layouts.cbt', ['form' => json_encode($form)]);
    }
}
