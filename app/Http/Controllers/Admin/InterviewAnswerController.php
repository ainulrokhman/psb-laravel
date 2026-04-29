<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InterviewAnswer;
use App\Models\InterviewQuestion;
use App\Models\User;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class InterviewAnswerController extends Controller
{
    use JenjangFilterable;

    /**
     * Show jenjang selection and student list
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        // Get jenjang based on admin access
        $adminJenjangId = $this->getAdminJenjangId();

        if ($adminJenjangId) {
            // Admin jenjang - redirect langsung ke list siswa jenjang tersebut
            $jenjangs = \App\Models\Jenjang::where('id', $adminJenjangId)->get();
        } else {
            // Super admin - tampilkan semua jenjang
            $jenjangs = \App\Models\Jenjang::orderBy('jenjang')->get();
        }

        // Get all kategori for filter
        $kategoris = \App\Models\Kategori::orderBy('kategori')->get();

        return view('admin.interview-answers.index', [
            'page_title' => 'Wawancara Siswa',
            'jenjangs' => $jenjangs,
            'adminJenjangId' => $adminJenjangId,
            'kategoris' => $kategoris,
        ]);
    }

    /**
     * Get students by jenjang for DataTables
     */
    public function getStudentsByJenjang(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk melihat siswa jenjang ini.'], 403);
        }

        try {
            // Get total questions for this jenjang (cache for better performance)
            $totalQuestions = InterviewQuestion::byJenjang($jenjangId)->active()->count();

            // Base query - hanya siswa yang sudah membayar formulir
            $query = User::with(['jenjang', 'nomorPendaftaran'])
                ->whereHas('role', function ($query) {
                    $query->where('name', 'Santri');
                })
                ->where('jenjang_id', $jenjangId)
                ->whereHas('tagihans', function ($query) {
                    $query->where('item_type', 'formulir')
                        ->whereIn('status', ['paid', 'settlement']);
                })
                ->select(['id', 'full_name', 'phone', 'email', 'jenjang_id', 'kategori_id', 'jenis_kelamin']);

            // Filter kategori
            if ($request->has('kategori_id') && $request->kategori_id) {
                $query->where('kategori_id', $request->kategori_id);
            }

            // Filter jenis kelamin
            if ($request->has('jenis_kelamin') && $request->jenis_kelamin) {
                $query->where('jenis_kelamin', $request->jenis_kelamin);
            }

            // Filter usia kelompok
            if ($request->has('age_group') && $request->age_group) {
                $query->whereHas('userAgeGroup', function ($query) use ($request) {
                    $query->where('age_group', $request->age_group);
                });
            }

            // Search
            if ($request->has('search') && $request->search['value']) {
                $searchValue = $request->search['value'];
                $query->where(function ($q) use ($searchValue) {
                    $q->where('full_name', 'like', "%{$searchValue}%")
                        ->orWhere('phone', 'like', "%{$searchValue}%")
                        ->orWhere('email', 'like', "%{$searchValue}%")
                        ->orWhereHas('nomorPendaftaran', function ($query) use ($searchValue) {
                            $query->where('nomor', 'like', "%{$searchValue}%");
                        });
                });
            }

            // Clone query untuk menghitung total records (sebelum search)
            $totalRecordsQuery = clone $query;
            $totalRecords = $totalRecordsQuery->count();

            // Ordering
            if ($request->has('order')) {
                $orderColumn = $request->order[0]['column'];
                $orderDir = $request->order[0]['dir'];

                $columns = ['id', 'full_name', 'nomor_pendaftaran', 'phone', 'progress'];
                if (isset($columns[$orderColumn]) && $columns[$orderColumn] !== 'progress') {
                    if ($columns[$orderColumn] === 'nomor_pendaftaran') {
                        $query->orderBy(
                            \DB::raw('(SELECT nomor FROM nomor_pendaftaran WHERE nomor_pendaftaran.user_id = users.id LIMIT 1)'),
                            $orderDir
                        );
                    } else {
                        $query->orderBy($columns[$orderColumn], $orderDir);
                    }
                }
            } else {
                $query->orderBy('full_name', 'asc');
            }

            // Records filtered (setelah search)
            $recordsFiltered = $query->count();

            // Pagination
            $start = $request->input('start', 0);
            $length = $request->input('length', 10);
            $query->skip($start)->take($length);

            $students = $query->get();

            // Format data for DataTables
            $data = $students->map(function ($student) use ($jenjangId, $totalQuestions) {
                // Hitung jumlah pertanyaan unik yang sudah dijawab (bukan jumlah total answers)
                // Karena checkbox bisa memiliki multiple answers per question
                $answeredQuestionIds = InterviewAnswer::where('user_id', $student->id)
                    ->whereHas('question', function ($query) use ($jenjangId) {
                        $query->byJenjang($jenjangId)->active();
                    })
                    ->pluck('interview_question_id')
                    ->unique()
                    ->count();

                // Pastikan progress tidak melebihi 100%
                $progressPercentage = $totalQuestions > 0
                    ? min(round(($answeredQuestionIds / $totalQuestions) * 100), 100)
                    : 0;

                return [
                    'id' => $student->id,
                    'full_name' => $student->full_name,
                    'phone' => $student->phone ?? '-',
                    'email' => $student->email ?? '-',
                    'nomor_pendaftaran' => $student->nomorPendaftaran->nomor ?? '-',
                    'total_questions' => $totalQuestions,
                    'answered_questions' => $answeredQuestionIds,
                    'progress_percentage' => $progressPercentage,
                ];
            });

            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'draw' => intval($request->input('draw', 0)),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show interview form for specific user
     */
    public function show($userId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $user = User::with('jenjang')->findOrFail($userId);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $user->jenjang_id != $adminJenjangId) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk melihat wawancara user ini.');
        }

        // Get questions for user's jenjang
        $questions = InterviewQuestion::with(['options', 'answers' => function ($query) use ($userId) {
            $query->where('user_id', $userId);
        }])
            ->byJenjang($user->jenjang_id)
            ->active()
            ->ordered()
            ->get();

        return view('admin.interview-answers.show', [
            'page_title' => 'Wawancara - ' . $user->full_name,
            'user' => $user,
            'questions' => $questions,
        ]);
    }

    /**
     * Save or update answer
     */
    public function store(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'interview_question_id' => 'required|exists:interview_questions,id',
            'answer_text' => 'nullable|string',
            'selected_option_id' => 'nullable|exists:interview_options,id',
            'selected_option_ids' => 'nullable|array',
            'selected_option_ids.*' => 'exists:interview_options,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = User::findOrFail($request->user_id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $user->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengisi wawancara user ini.'], 403);
        }

        $question = InterviewQuestion::findOrFail($request->interview_question_id);

        // Validate answer type matches question type
        if (in_array($question->question_type, ['text', 'textarea']) && !$request->answer_text) {
            return response()->json(['success' => false, 'message' => 'Jawaban harus diisi'], 422);
        }

        if ($question->question_type === 'radio' && !$request->selected_option_id) {
            return response()->json(['success' => false, 'message' => 'Pilihan jawaban harus diisi'], 422);
        }

        if ($question->question_type === 'checkbox' && (!$request->selected_option_ids || count($request->selected_option_ids) === 0)) {
            return response()->json(['success' => false, 'message' => 'Pilih minimal satu jawaban'], 422);
        }

        try {
            // Handle checkbox - multiple answers
            if ($question->question_type === 'checkbox') {
                // Hapus semua jawaban checkbox yang lama untuk pertanyaan ini
                InterviewAnswer::where('user_id', $request->user_id)
                    ->where('interview_question_id', $request->interview_question_id)
                    ->delete();

                // Simpan semua jawaban checkbox yang baru
                $answers = [];
                $notes = $request->notes;

                foreach ($request->selected_option_ids as $optionId) {
                    $answer = InterviewAnswer::create([
                        'user_id' => $request->user_id,
                        'interview_question_id' => $request->interview_question_id,
                        'selected_option_id' => $optionId,
                        'notes' => $notes, // Notes sama untuk semua checkbox answer
                        'filled_by' => 'admin',
                    ]);
                    $answers[] = $answer->load(['question', 'selectedOption']);
                }

                // Update notes untuk semua jawaban checkbox (agar konsisten)
                if ($notes) {
                    InterviewAnswer::where('user_id', $request->user_id)
                        ->where('interview_question_id', $request->interview_question_id)
                        ->update(['notes' => $notes]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Jawaban berhasil disimpan',
                    'answers' => $answers,
                    'answer' => $answers[0] ?? null // Untuk backward compatibility
                ]);
            } else {
                // Handle text, textarea, radio - single answer
                $answer = InterviewAnswer::updateOrCreate(
                    [
                        'user_id' => $request->user_id,
                        'interview_question_id' => $request->interview_question_id,
                    ],
                    [
                        'answer_text' => in_array($question->question_type, ['text', 'textarea']) ? $request->answer_text : null,
                        'selected_option_id' => $question->question_type === 'radio' ? $request->selected_option_id : null,
                        'notes' => $request->notes,
                        'filled_by' => 'admin',
                    ]
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Jawaban berhasil disimpan',
                    'answer' => $answer->load(['question', 'selectedOption'])
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update notes only
     */
    public function updateNotes(Request $request, $answerId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $answer = InterviewAnswer::with('user')->findOrFail($answerId);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $answer->user->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate catatan ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $answer->update([
                'notes' => $request->notes,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Catatan berhasil disimpan',
                'answer' => $answer
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user answers for specific question
     */
    public function getUserAnswers($userId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $user = User::findOrFail($userId);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $user->jenjang_id != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk melihat jawaban user ini.'], 403);
        }

        $answers = InterviewAnswer::with(['question', 'selectedOption'])
            ->byUser($userId)
            ->get();

        return response()->json([
            'success' => true,
            'answers' => $answers
        ]);
    }
}
