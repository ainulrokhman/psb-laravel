<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InterviewAnswer;
use App\Models\InterviewQuestion;
use App\Models\User;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class InterviewReportController extends Controller
{
    use JenjangFilterable;

    /**
     * Display interview report page
     */
    public function index(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        // Get jenjang based on admin access
        $adminJenjangId = $this->getAdminJenjangId();

        if ($adminJenjangId) {
            $jenjangs = Jenjang::where('id', $adminJenjangId)->get();
        } else {
            $jenjangs = Jenjang::orderBy('jenjang')->get();
        }

        // Get all kategoris for filter
        $kategoris = Kategori::orderBy('kategori')->get();

        // Get selected filters from request
        $selectedJenjangId = $request->get('jenjang_id');
        if ($adminJenjangId && !$selectedJenjangId) {
            $selectedJenjangId = $adminJenjangId;
        }
        $selectedKategoriId = $request->get('kategori_id', '');
        $selectedJenisKelamin = $request->get('jenis_kelamin', '');

        return view('admin.interview-report.index', [
            'page_title' => 'Laporan Wawancara',
            'jenjangs' => $jenjangs,
            'kategoris' => $kategoris,
            'adminJenjangId' => $adminJenjangId,
            'selectedJenjangId' => $selectedJenjangId,
            'selectedKategoriId' => $selectedKategoriId,
            'selectedJenisKelamin' => $selectedJenisKelamin,
        ]);
    }

    /**
     * Get report data via AJAX
     */
    public function getData(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $jenjangId = $request->get('jenjang_id');
        $kategoriId = $request->get('kategori_id');
        $jenisKelamin = $request->get('jenis_kelamin');

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk melihat laporan jenjang ini.'], 403);
        }

        if (!$jenjangId) {
            return response()->json(['success' => false, 'message' => 'Pilih jenjang terlebih dahulu'], 422);
        }

        try {
            // Get questions for this jenjang
            $questions = InterviewQuestion::with(['options' => function ($query) {
                $query->orderBy('order', 'asc')->orderBy('id', 'asc');
            }])
                ->byJenjang($jenjangId)
                ->active()
                ->ordered()
                ->get();

            $totalQuestions = $questions->count();

            // Base query - hanya siswa yang sudah membayar formulir
            $query = User::with(['jenjang', 'nomorPendaftaran', 'kategori'])
                ->whereHas('role', function ($query) {
                    $query->where('name', 'Santri');
                })
                ->where('jenjang_id', $jenjangId)
                ->whereHas('tagihans', function ($query) {
                    $query->where('item_type', 'formulir')
                        ->whereIn('status', ['paid', 'settlement']);
                });

            // Filter kategori
            if ($kategoriId) {
                $query->where('kategori_id', $kategoriId);
            }

            // Filter jenis kelamin
            if ($jenisKelamin) {
                $query->where('jenis_kelamin', $jenisKelamin);
            }

            $students = $query->orderBy('full_name', 'asc')->get();

            // Format questions for header
            $questionsData = $questions->map(function ($question, $index) {
                $options = [];
                if (in_array($question->question_type, ['radio', 'checkbox']) && $question->options) {
                    $options = $question->options->map(function ($option, $optIndex) {
                        return [
                            'id' => $option->id,
                            'text' => $option->option_text,
                            'order' => $option->order ?? $optIndex,
                            'label' => chr(65 + $optIndex), // A, B, C, etc. (based on array index)
                        ];
                    })->values()->toArray();
                }

                return [
                    'id' => $question->id,
                    'number' => $index + 1,
                    'text' => $question->question_text,
                    'type' => $question->question_type,
                    'options' => $options,
                ];
            })->values();

            // Format data with interview progress and answers (pivot format)
            $data = $students->map(function ($student) use ($jenjangId, $totalQuestions, $questions) {
                // Get all answers for this student
                $allAnswers = InterviewAnswer::with(['question', 'selectedOption'])
                    ->where('user_id', $student->id)
                    ->whereHas('question', function ($query) use ($jenjangId) {
                        $query->byJenjang($jenjangId)->active();
                    })
                    ->get();

                // Hitung jumlah pertanyaan unik yang sudah dijawab
                $answeredQuestionIds = $allAnswers->pluck('interview_question_id')->unique();
                $answeredCount = $answeredQuestionIds->count();

                $progressPercentage = $totalQuestions > 0
                    ? min(round(($answeredCount / $totalQuestions) * 100), 100)
                    : 0;

                // Format answers per question (for pivot table)
                $answersByQuestion = [];
                foreach ($questions as $question) {
                    $questionAnswers = $allAnswers->where('interview_question_id', $question->id);
                    $notes = $questionAnswers->first() ? $questionAnswers->first()->notes : null;

                    $answerText = '';
                    if ($questionAnswers->isEmpty()) {
                        $answerText = 'Belum dijawab';
                    } else if ($question->question_type === 'checkbox') {
                        $selectedOptions = $questionAnswers->map(function ($answer) {
                            return $answer->selectedOption ? $answer->selectedOption->option_text : null;
                        })->filter()->values()->toArray();
                        $answerText = !empty($selectedOptions) ? implode(', ', $selectedOptions) : '-';
                    } else if ($question->question_type === 'radio') {
                        $answer = $questionAnswers->first();
                        $answerText = $answer->selectedOption ? $answer->selectedOption->option_text : '-';
                    } else if (in_array($question->question_type, ['text', 'textarea'])) {
                        $answer = $questionAnswers->first();
                        $answerText = $answer->answer_text ?? '-';
                    }

                    $answersByQuestion[$question->id] = [
                        'answer' => $answerText,
                        'notes' => $notes,
                    ];
                }

                return [
                    'id' => $student->id,
                    'full_name' => $student->full_name,
                    'nomor_pendaftaran' => $student->nomorPendaftaran->nomor ?? '-',
                    'jenjang' => $student->jenjang->jenjang ?? '-',
                    'kategori' => $student->kategori->kategori ?? '-',
                    'jenis_kelamin' => $student->jenis_kelamin ?? '-',
                    'phone' => $student->phone ?? '-',
                    'total_questions' => $totalQuestions,
                    'answered_questions' => $answeredCount,
                    'progress_percentage' => $progressPercentage,
                    'status' => $progressPercentage === 100 ? 'Selesai' : 'Belum Selesai',
                    'answers_by_question' => $answersByQuestion,
                ];
            })->filter()->values();

            return response()->json([
                'success' => true,
                'questions' => $questionsData,
                'data' => $data,
                'total' => $data->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export report to Excel
     */
    public function exportExcel(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || ($currentUser->role->name !== 'Administrator' && !isset($currentUser->assigned_jenjang_id))) {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $jenjangId = $request->get('jenjang_id');
        $kategoriId = $request->get('kategori_id');
        $jenisKelamin = $request->get('jenis_kelamin');

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk export laporan jenjang ini.');
        }

        if (!$jenjangId) {
            return redirect()->back()->with('error', 'Pilih jenjang terlebih dahulu');
        }

        try {
            // Get jenjang info
            $jenjang = Jenjang::findOrFail($jenjangId);

            // Get questions for this jenjang
            $questions = InterviewQuestion::with(['options' => function ($query) {
                $query->orderBy('order', 'asc')->orderBy('id', 'asc');
            }])
                ->byJenjang($jenjangId)
                ->active()
                ->ordered()
                ->get();

            $totalQuestions = $questions->count();

            // Base query
            $query = User::with(['jenjang', 'nomorPendaftaran', 'kategori'])
                ->whereHas('role', function ($query) {
                    $query->where('name', 'Santri');
                })
                ->where('jenjang_id', $jenjangId)
                ->whereHas('tagihans', function ($query) {
                    $query->where('item_type', 'formulir')
                        ->whereIn('status', ['paid', 'settlement']);
                });

            // Apply filters
            if ($kategoriId) {
                $query->where('kategori_id', $kategoriId);
            }
            if ($jenisKelamin) {
                $query->where('jenis_kelamin', $jenisKelamin);
            }

            $students = $query->orderBy('full_name', 'asc')->get();

            // Create spreadsheet
            $spreadsheet = new Spreadsheet();

            // Remove default sheet
            $spreadsheet->removeSheetByIndex(0);

            // Create sheet for questions list (first sheet)
            $questionsSheet = $spreadsheet->createSheet(0);
            $questionsSheet->setTitle('Daftar Soal');
            $this->createQuestionsSheet($questionsSheet, $questions, $jenjang);

            // Create main report sheet (second sheet)
            $sheet = $spreadsheet->createSheet(1);
            $sheet->setTitle('Laporan Wawancara');

            // Calculate last column for merging
            $lastCol = $this->getColumnLetter(count($questions) + 1);

            // Header
            $row = 1;
            $sheet->setCellValue('A' . $row, 'LAPORAN WAWANCARA SISWA');
            $sheet->mergeCells('A' . $row . ':' . $lastCol . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(30);
            $row++;

            // Jenjang info
            $sheet->setCellValue('A' . $row, 'Jenjang: ' . $jenjang->jenjang);
            $sheet->mergeCells('A' . $row . ':' . $lastCol . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ]);
            $row++;

            // Filter info
            $filterText = 'Filter: ';
            $filters = [];
            if ($kategoriId) {
                $kategori = Kategori::find($kategoriId);
                $filters[] = 'Kategori: ' . ($kategori ? $kategori->kategori : '-');
            }
            if ($jenisKelamin) {
                $filters[] = 'Jenis Kelamin: ' . $jenisKelamin;
            }
            if (!empty($filters)) {
                $lastCol = $this->getColumnLetter(count($questions) + 1);
                $sheet->setCellValue('A' . $row, $filterText . implode(', ', $filters));
                $sheet->mergeCells('A' . $row . ':' . $lastCol . $row);
                $sheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                ]);
                $row++;
            }

            $row++; // Empty row

            // Store header row for freeze pane
            $headerRow = $row;

            // Build header row: Only numbers (1, 2, 3, dst) - matching UI
            $col = 'B';
            $sheet->setCellValue('A' . $row, 'Nama Lengkap');
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            foreach ($questions as $qIndex => $question) {
                $sheet->setCellValue($col . $row, $qIndex + 1);
                $sheet->getStyle($col . $row)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '4472C4'],
                    ],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $col++;
            }
            $row++;

            // Data rows (pivot format)
            foreach ($students as $student) {
                // Get all answers for this student
                $allAnswers = InterviewAnswer::with(['question', 'selectedOption'])
                    ->where('user_id', $student->id)
                    ->whereHas('question', function ($query) use ($jenjangId) {
                        $query->byJenjang($jenjangId)->active();
                    })
                    ->get();

                $answeredQuestionIds = $allAnswers->pluck('interview_question_id')->unique();
                $answeredCount = $answeredQuestionIds->count();

                // Nama lengkap dengan nomor pendaftaran
                $sheet->setCellValue('A' . $row, $student->full_name . ' (' . ($student->nomorPendaftaran->nomor ?? '-') . ')');
                $sheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['bold' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Jawaban untuk setiap soal
                $col = 'B';
                foreach ($questions as $question) {
                    $questionAnswers = $allAnswers->where('interview_question_id', $question->id);
                    $notes = $questionAnswers->first() ? $questionAnswers->first()->notes : null;

                    // Format answer based on question type
                    $answerText = '';
                    if ($questionAnswers->isEmpty()) {
                        $answerText = 'Belum dijawab';
                    } else if ($question->question_type === 'checkbox') {
                        $selectedOptions = $questionAnswers->map(function ($answer) {
                            return $answer->selectedOption ? $answer->selectedOption->option_text : null;
                        })->filter()->values()->toArray();
                        $answerText = !empty($selectedOptions) ? implode(', ', $selectedOptions) : '-';
                    } else if ($question->question_type === 'radio') {
                        $answer = $questionAnswers->first();
                        $answerText = $answer->selectedOption ? $answer->selectedOption->option_text : '-';
                    } else if (in_array($question->question_type, ['text', 'textarea'])) {
                        $answer = $questionAnswers->first();
                        $answerText = $answer->answer_text ?? '-';
                    }

                    // Combine answer and notes (without wrap text)
                    $cellValue = $answerText;
                    if ($notes) {
                        $cellValue .= ' [Catatan: ' . $notes . ']';
                    }

                    $sheet->setCellValue($col . $row, $cellValue);
                    $sheet->getStyle($col . $row)->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $col++;
                }

                $row++;
            }

            // Set column widths
            $sheet->getColumnDimension('A')->setWidth(35);
            $col = 'B';
            foreach ($questions as $question) {
                $sheet->getColumnDimension($col)->setWidth(30);
                $col++;
            }

            // Freeze header row and first column
            $sheet->freezePane('B' . ($headerRow + 1));

            // Generate filename
            $filename = 'Laporan_Wawancara_' . str_replace(' ', '_', $jenjang->jenjang) . '_' . date('Y-m-d_H-i-s') . '.xlsx';

            // Create writer and output
            $writer = new Xlsx($spreadsheet);
            $tempFile = tempnam(sys_get_temp_dir(), 'excel_export_');
            $writer->save($tempFile);

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal export data: ' . $e->getMessage());
        }
    }

    /**
     * Create questions sheet with list of questions and options
     */
    private function createQuestionsSheet($sheet, $questions, $jenjang)
    {
        $row = 1;

        // Header
        $sheet->setCellValue('A' . $row, 'DAFTAR SOAL WAWANCARA');
        $sheet->mergeCells('A' . $row . ':C' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row++;

        // Jenjang info
        $sheet->setCellValue('A' . $row, 'Jenjang: ' . $jenjang->jenjang);
        $sheet->mergeCells('A' . $row . ':C' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $row++;
        $row++; // Empty row

        // Table header
        $sheet->setCellValue('A' . $row, 'No');
        $sheet->setCellValue('B' . $row, 'Pertanyaan');
        $sheet->setCellValue('C' . $row, 'Pilihan Jawaban');

        $sheet->getStyle('A' . $row . ':C' . $row)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $row++;

        // Questions data
        foreach ($questions as $index => $question) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_TOP],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            $sheet->setCellValue('B' . $row, $question->question_text);
            $sheet->getStyle('B' . $row)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_TOP],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            // Options
            $optionsText = '';
            if (in_array($question->question_type, ['radio', 'checkbox']) && $question->options->count() > 0) {
                $optionsList = [];
                foreach ($question->options as $optIndex => $option) {
                    $label = chr(65 + $optIndex); // A, B, C, etc.
                    $optionsList[] = $label . '. ' . $option->option_text;
                }
                $optionsText = implode(' | ', $optionsList);
            } else {
                $optionsText = 'Teks bebas';
            }

            $sheet->setCellValue('C' . $row, $optionsText);
            $sheet->getStyle('C' . $row)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_TOP],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            $row++;
        }

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(60);
        $sheet->getColumnDimension('C')->setWidth(50);

        // Freeze header row
        $sheet->freezePane('A4');
    }

    /**
     * Helper method to get Excel column letter from number (1-based)
     * Example: 1 = A, 2 = B, 27 = AA, etc.
     */
    private function getColumnLetter($number)
    {
        $letter = '';
        while ($number > 0) {
            $number--;
            $letter = chr(65 + ($number % 26)) . $letter;
            $number = intval($number / 26);
        }
        return $letter ?: 'A';
    }
}
