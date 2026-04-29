<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\InterviewAnswer;
use App\Models\InterviewQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class InterviewController extends Controller
{
    /**
     * Show interview questions for current user
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser) {
            return redirect('/')->with('error', 'Silakan login terlebih dahulu');
        }

        // Get questions for user's jenjang
        $questions = InterviewQuestion::with(['options', 'answers' => function($query) use ($currentUser) {
            $query->where('user_id', $currentUser->id);
        }])
            ->byJenjang($currentUser->jenjang_id)
            ->active()
            ->ordered()
            ->get();

        return view('member.interview.index', [
            'page_title' => 'Formulir Wawancara',
            'questions' => $questions,
        ]);
    }

    /**
     * Save or update answer from student
     */
    public function store(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser) {
            return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu'], 403);
        }

        $validator = Validator::make($request->all(), [
            'interview_question_id' => 'required|exists:interview_questions,id',
            'answer_text' => 'nullable|string',
            'selected_option_id' => 'nullable|exists:interview_options,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $question = InterviewQuestion::findOrFail($request->interview_question_id);

        // Validate answer type matches question type
        if ($question->question_type === 'essay' && !$request->answer_text) {
            return response()->json(['success' => false, 'message' => 'Jawaban essay harus diisi'], 422);
        }

        if ($question->question_type === 'multiple_choice' && !$request->selected_option_id) {
            return response()->json(['success' => false, 'message' => 'Pilihan jawaban harus diisi'], 422);
        }

        // Check if question belongs to user's jenjang
        if ($question->jenjang_id != $currentUser->jenjang_id) {
            return response()->json(['success' => false, 'message' => 'Soal tidak sesuai dengan jenjang Anda'], 403);
        }

        try {
            $answer = InterviewAnswer::updateOrCreate(
                [
                    'user_id' => $currentUser->id,
                    'interview_question_id' => $request->interview_question_id,
                ],
                [
                    'answer_text' => $question->question_type === 'essay' ? $request->answer_text : null,
                    'selected_option_id' => $question->question_type === 'multiple_choice' ? $request->selected_option_id : null,
                    'filled_by' => 'student',
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Jawaban berhasil disimpan',
                'answer' => $answer->load(['question', 'selectedOption'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's answers
     */
    public function getAnswers()
    {
        $currentUser = Session::get('user');
        if (!$currentUser) {
            return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu'], 403);
        }

        $answers = InterviewAnswer::with(['question', 'selectedOption'])
            ->byUser($currentUser->id)
            ->get();

        return response()->json([
            'success' => true,
            'answers' => $answers
        ]);
    }
}
