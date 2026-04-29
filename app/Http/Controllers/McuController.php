<?php

namespace App\Http\Controllers;

use App\Models\FormQuestion;
use App\Models\QnA;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class McuController extends Controller
{
    public function index()
    {
        $user = User::where('id', Session::get('user')->id)->with('kategori')->first();
        $form = FormQuestion::where('slug', 'mcu')
            ->with(['formOption', 'formAnswer' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->get()->toArray();
        $data = [
            'user' => $user,
            'form' => $form,
            'qna' => QnA::where('category', '=', 'mcu')->get(),
            'page_title' => 'Medical Check Up'
        ];
        return view('mcu', $data);
    }
}
