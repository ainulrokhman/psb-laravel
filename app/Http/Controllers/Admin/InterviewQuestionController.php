<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InterviewQuestion;
use App\Models\InterviewOption;
use App\Models\Jenjang;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class InterviewQuestionController extends Controller
{
    use JenjangFilterable;

    /**
     * Display listing of interview questions
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $adminJenjangId = $this->getAdminJenjangId();

        // Filter jenjangs for admin jenjang
        $jenjangsQuery = Jenjang::with('jenjangKategori')->orderBy('jenjang');
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $jenjangs = $jenjangsQuery->get();

        return view('admin.interview-questions.index', [
            'page_title' => 'Manajemen Soal Wawancara',
            'jenjangs' => $jenjangs,
            'adminJenjangId' => $adminJenjangId,
        ]);
    }

    /**
     * Get questions by jenjang (AJAX)
     */
    public function getByJenjang($jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke jenjang ini.'], 403);
        }

        $questions = InterviewQuestion::with(['options'])
            ->byJenjang($jenjangId)
            ->ordered()
            ->get();

        return response()->json([
            'success' => true,
            'questions' => $questions
        ]);
    }

    /**
     * Store single question
     */
    public function store(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'jenjang_id' => 'required|exists:jenjangs,id',
            'question_text' => 'required|string',
            'question_type' => 'required|in:text,textarea,radio,checkbox',
            'multiple_answers' => 'boolean',
            'is_active' => 'boolean',
            'options' => 'required_if:question_type,radio,checkbox|array|min:2',
            'options.*.option_text' => 'required_if:question_type,radio,checkbox|string',
            'options.*.is_correct' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $request->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menambah soal ke jenjang ini.'], 403);
        }

        try {
            DB::beginTransaction();

            // Get max order for this jenjang and increment
            $maxOrder = InterviewQuestion::where('jenjang_id', $request->jenjang_id)->max('order') ?? -1;

            // Convert boolean values properly
            $multipleAnswers = $request->has('multiple_answers')
                ? filter_var($request->multiple_answers, FILTER_VALIDATE_BOOLEAN)
                : ($request->question_type === 'checkbox');
            $isActive = $request->has('is_active')
                ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
                : true;

            $question = InterviewQuestion::create([
                'jenjang_id' => $request->jenjang_id,
                'question_text' => $request->question_text,
                'question_type' => $request->question_type,
                'multiple_answers' => $multipleAnswers,
                'order' => $maxOrder + 1,
                'is_active' => $isActive,
            ]);

            // Create options if radio or checkbox
            if (in_array($request->question_type, ['radio', 'checkbox']) && $request->options) {
                foreach ($request->options as $index => $optionData) {
                    // Convert is_correct to boolean, default to false (0) if not provided
                    $isCorrect = isset($optionData['is_correct'])
                        ? filter_var($optionData['is_correct'], FILTER_VALIDATE_BOOLEAN)
                        : false;

                    InterviewOption::create([
                        'interview_question_id' => $question->id,
                        'option_text' => $optionData['option_text'],
                        'is_correct' => $isCorrect,
                        'order' => $index,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Soal berhasil ditambahkan',
                'question' => $question->load('options')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk insert questions
     */
    public function bulkStore(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'jenjang_id' => 'required|exists:jenjangs,id',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string',
            'questions.*.question_type' => 'required|in:text,textarea,radio,checkbox',
            'questions.*.multiple_answers' => 'boolean',
            'questions.*.options' => 'array|min:2',
            'questions.*.options.*.option_text' => 'required_with:questions.*.options|string',
            'questions.*.options.*.is_correct' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $request->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menambah soal ke jenjang ini.'], 403);
        }

        try {
            DB::beginTransaction();

            // Get max order for this jenjang
            $maxOrder = InterviewQuestion::where('jenjang_id', $request->jenjang_id)->max('order') ?? -1;

            $createdQuestions = [];
            foreach ($request->questions as $index => $questionData) {
                $question = InterviewQuestion::create([
                    'jenjang_id' => $request->jenjang_id,
                    'question_text' => $questionData['question_text'],
                    'question_type' => $questionData['question_type'],
                    'multiple_answers' => $questionData['multiple_answers'] ?? ($questionData['question_type'] === 'checkbox'),
                    'order' => $maxOrder + 1 + $index,
                    'is_active' => true,
                ]);

                // Create options if radio or checkbox
                if (in_array($questionData['question_type'], ['radio', 'checkbox']) && isset($questionData['options'])) {
                    foreach ($questionData['options'] as $optionIndex => $optionData) {
                        // Convert is_correct to boolean, default to false (0) if not provided
                        $isCorrect = isset($optionData['is_correct'])
                            ? filter_var($optionData['is_correct'], FILTER_VALIDATE_BOOLEAN)
                            : false;

                        InterviewOption::create([
                            'interview_question_id' => $question->id,
                            'option_text' => $optionData['option_text'],
                            'is_correct' => $isCorrect,
                            'order' => $optionIndex,
                        ]);
                    }
                }

                $createdQuestions[] = $question->load('options');
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($createdQuestions) . ' soal berhasil ditambahkan',
                'questions' => $createdQuestions
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update question
     */
    public function update(Request $request, $id)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $question = InterviewQuestion::findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $question->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate soal ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'question_text' => 'nullable|string',
            'question_type' => 'nullable|in:text,textarea,radio,checkbox',
            'multiple_answers' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'options' => 'nullable|array|min:2',
            'options.*.option_text' => 'required_with:options|string',
            'options.*.is_correct' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            // Update question
            $updateData = [];
            if ($request->has('question_text')) {
                $updateData['question_text'] = $request->question_text;
            }
            if ($request->has('question_type')) {
                $updateData['question_type'] = $request->question_type;
                // Auto-update multiple_answers based on question_type when type changes
                $updateData['multiple_answers'] = $request->question_type === 'checkbox';
            }
            if ($request->has('multiple_answers')) {
                // Convert to proper boolean (only if question_type is not being updated)
                if (!isset($updateData['question_type'])) {
                    $updateData['multiple_answers'] = filter_var($request->multiple_answers, FILTER_VALIDATE_BOOLEAN);
                }
            }
            if ($request->has('is_active')) {
                // Convert to proper boolean
                $updateData['is_active'] = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
            }

            if (!empty($updateData)) {
                $question->update($updateData);
            }

            // Update options if provided
            if ($request->has('options')) {
                // Delete existing options
                $question->options()->delete();

                // Create new options
                foreach ($request->options as $index => $optionData) {
                    // Convert is_correct to boolean, default to false (0) if not provided
                    $isCorrect = isset($optionData['is_correct'])
                        ? filter_var($optionData['is_correct'], FILTER_VALIDATE_BOOLEAN)
                        : false;

                    InterviewOption::create([
                        'interview_question_id' => $question->id,
                        'option_text' => $optionData['option_text'],
                        'is_correct' => $isCorrect,
                        'order' => $index,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Soal berhasil diupdate',
                'question' => $question->load('options')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete question
     */
    public function destroy($id)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $question = InterviewQuestion::findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $question->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menghapus soal ini.'], 403);
        }

        try {
            $question->delete(); // Options will be cascade deleted

            return response()->json([
                'success' => true,
                'message' => 'Soal berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show bulk insert form
     */
    public function bulkCreate()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $adminJenjangId = $this->getAdminJenjangId();

        // Filter jenjangs for admin jenjang
        $jenjangsQuery = Jenjang::with('jenjangKategori')->orderBy('jenjang');
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $jenjangs = $jenjangsQuery->get();

        return view('admin.interview-questions.bulk-create', [
            'page_title' => 'Bulk Insert Soal Wawancara',
            'jenjangs' => $jenjangs,
            'adminJenjangId' => $adminJenjangId,
        ]);
    }

    /**
     * Update questions order (for drag and drop)
     */
    public function updateOrder(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate urutan soal jenjang ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'questions' => 'required|array',
            'questions.*.question_id' => 'required|exists:interview_questions,id',
            'questions.*.order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($request->questions as $questionData) {
                InterviewQuestion::where('id', $questionData['question_id'])
                    ->where('jenjang_id', $jenjangId)
                    ->update(['order' => $questionData['order']]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Urutan soal berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
