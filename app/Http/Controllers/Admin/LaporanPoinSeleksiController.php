<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SeleksiPointService;
use Illuminate\Http\Request;
use App\Models\Jenjang;
use App\Models\User;
use App\Models\Kategori;
use App\Models\SeleksiPointCategory;
use App\Models\SeleksiPointSetting;
use App\Models\StudentSeleksiPoint;
use App\Models\StudentSeleksiStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanPoinSeleksiController extends Controller
{
    public function __construct(private SeleksiPointService $pointService) {}

    public function index()
    {
        $sessionUser = session('user');
        $isAdminJenjang = $sessionUser && isset($sessionUser->assigned_jenjang_id) && $sessionUser->assigned_jenjang_id !== null;

        $jenjangQuery = Jenjang::query();
        if ($isAdminJenjang) {
            $jenjangQuery->where('id', $sessionUser->assigned_jenjang_id);
        }
        $jenjangs = $jenjangQuery->get();
        $kategoris = Kategori::where('enabled', true)->get();

        $page_title = 'Laporan Poin Seleksi';
        return view('admin.laporan-poin-seleksi.index', compact('jenjangs', 'kategoris', 'page_title'));
    }

    public function getData(Request $request)
    {
        $sessionUser = session('user');
        $isAdminJenjang = $sessionUser && isset($sessionUser->assigned_jenjang_id) && $sessionUser->assigned_jenjang_id !== null;

        $jenjangId = $request->get('jenjang_id');
        
        // Cek permission Jenjang
        if ($isAdminJenjang) {
            $jenjangId = $sessionUser->assigned_jenjang_id;
        }

        if (!$jenjangId) {
            return DataTables::of(collect([]))->make(true);
        }



        $query = User::with(['jenjang', 'nomorPendaftaran', 'seleksiPoints', 'kategori'])
            ->whereHas('role', function ($query) {
                $query->where('name', 'Santri');
            })
            ->where('jenjang_id', $jenjangId);

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        $query->select('users.*')
            ->selectSub(
                StudentSeleksiPoint::selectRaw('COALESCE(SUM(point), 0)')
                    ->whereColumn('student_id', 'users.id'),
                'total_point'
            )
            ->selectSub(
                StudentSeleksiStatus::select('status')
                    ->whereColumn('student_id', 'users.id')
                    ->where('jenjang_id', $jenjangId)
                    ->limit(1),
                'seleksi_status'
            );

        // Hanya tampilkan siswa yang sudah membayar formulir (lunas)
        $query->whereHas('tagihans', function ($q) {
            $q->whereIn('status', ['paid', 'settlement']);
        });

        // Dapatkan kategori poin untuk jenjang ini
        $categories = SeleksiPointCategory::with('rules')->where('jenjang_id', $jenjangId)->get();


        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('nomor_pendaftaran', function ($row) {
                return $row->nomorPendaftaran ? $row->nomorPendaftaran->nomor : '-';
            })
            ->filterColumn('nomor_pendaftaran', function ($query, $keyword) {
                $query->whereHas('nomorPendaftaran', function ($q) use ($keyword) {
                    $q->where('nomor', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('kategori_siswa', function ($row) {
                return $row->kategori ? $row->kategori->kategori : '-';
            })
            ->addColumn('total_point', function ($row) {
                return (int) $row->total_point;
            })
            ->orderColumn('total_point', 'total_point $1')
            // Kolom dinamis poin per-kategori.
            // $row->seleksiPoints sudah di-eager-load via with() di atas —
            // tidak ada query tambahan per baris (N+1 tereleminasi).
            ->addColumn('dynamic_points', function ($row) use ($categories) {
                $studentPoints = $row->seleksiPoints->keyBy('category_id');
                $points = [];
                foreach ($categories as $category) {
                    $pt   = $studentPoints->get($category->id);
                    $desc = $pt ? $pt->description : '-';

                    // Normalise deskripsi lama yang tersimpan sebagai JSON array file path
                    if ($desc && $desc !== '-') {
                        $decoded = json_decode($desc, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $paths = array_values(array_filter($decoded, fn($v) => is_string($v)));
                            if (!empty($paths)) {
                                $desc = implode('|', $paths);
                            }
                        }
                    }

                    $points['cat_' . $category->id] = [
                        'point'              => $pt ? $pt->point : 0,
                        'description'        => $desc,
                        'is_manual_override' => $pt ? (bool) $pt->is_manual_override : false,
                    ];
                }
                return $points;
            })
            ->addColumn('seleksi_status', function ($row) {
                return $row->seleksi_status; // null | 'lolos' | 'gagal'
            })
            // Jangan escape dynamic_points — berisi nested object JSON
            ->rawColumns(['dynamic_points'])
            ->make(true);
    }

    public function getCategories(Request $request)
    {
        $sessionUser = session('user');
        $isAdminJenjang = $sessionUser && isset($sessionUser->assigned_jenjang_id) && $sessionUser->assigned_jenjang_id !== null;

        $jenjangId = $request->get('jenjang_id');
        if ($isAdminJenjang) {
            $jenjangId = $sessionUser->assigned_jenjang_id;
        }

        if (!$jenjangId) {
            return response()->json(['categories' => []]);
        }

        $categories = SeleksiPointCategory::with(['rules' => function ($q) {
                $q->orderBy('point', 'desc');
            }])
            ->where('jenjang_id', $jenjangId)
            ->select('id', 'name', 'calculation_type')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'categories' => $categories
        ]);
    }
    /**
     * Toggle status lolos/gagal per siswa secara manual.
     * Siklus: null → lolos → gagal → null
     */
    public function updateStatus(Request $request)
    {
        $request->validate([
            'student_id' => 'required|integer|exists:users,id',
            'jenjang_id' => 'required|integer|exists:jenjangs,id',
            'status'     => 'required|string|in:lolos,gagal,reset',
        ]);

        $sessionUser    = session('user');
        $isAdminJenjang = $sessionUser && isset($sessionUser->assigned_jenjang_id) && $sessionUser->assigned_jenjang_id !== null;

        // Admin jenjang hanya boleh ubah status untuk jenjangnya sendiri
        if ($isAdminJenjang && (int) $request->jenjang_id !== (int) $sessionUser->assigned_jenjang_id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($request->status === 'reset') {
            StudentSeleksiStatus::where('student_id', $request->student_id)
                ->where('jenjang_id', $request->jenjang_id)
                ->delete();
            return response()->json(['success' => true, 'status' => null]);
        }

        $record = StudentSeleksiStatus::updateOrCreate(
            [
                'student_id' => $request->student_id,
                'jenjang_id' => $request->jenjang_id,
            ],
            ['status' => $request->status]
        );

        return response()->json(['success' => true, 'status' => $record->status]);
    }

    /**
     * Simpan override poin manual untuk satu santri pada satu kategori.
     * Bekerja untuk semua tipe kategori (auto maupun manual).
     */
    public function saveOverridePoint(Request $request)
    {
        $request->validate([
            'student_id'  => 'required|integer|exists:users,id',
            'category_id' => 'required|integer|exists:seleksi_point_categories,id',
            'point'       => 'required|integer|min:0',
        ]);

        StudentSeleksiPoint::updateOrCreate(
            [
                'student_id'  => $request->student_id,
                'category_id' => $request->category_id,
            ],
            [
                'point'              => $request->point,
                'description'        => 'Override Manual Admin',
                'is_manual_override' => true,
            ]
        );

        Log::info('Manual point override', [
            'student_id'  => $request->student_id,
            'category_id' => $request->category_id,
            'point'       => $request->point,
            'by_user'     => session('user')?->id,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Reset poin yang diubah manual: hapus record dan langsung
     * evaluasi ulang secara otomatis agar nilai kembali ke kalkulasi sistem.
     */
    public function resetOverridePoint(Request $request)
    {
        $request->validate([
            'student_id'  => 'required|integer|exists:users,id',
            'category_id' => 'required|integer|exists:seleksi_point_categories,id',
            'jenjang_id'  => 'required|integer|exists:jenjangs,id',
        ]);

        $studentId = (int) $request->student_id;
        $jenjangId = (int) $request->jenjang_id;

        // Log setting yang digunakan — berguna untuk debug perbedaan hasil local vs prod
        $setting = \App\Models\SeleksiPointSetting::where('jenjang_id', $jenjangId)->first();
        Log::info('resetOverridePoint', [
            'student_id'         => $studentId,
            'category_id'        => (int) $request->category_id,
            'jenjang_id'         => $jenjangId,
            'age_reference_date' => $setting?->age_reference_date ?? '(tidak diset — pakai hari ini)',
        ]);

        // Hapus record override agar evaluasi otomatis bisa insert nilai baru
        StudentSeleksiPoint::where('student_id', $studentId)
            ->where('category_id', $request->category_id)
            ->delete();

        // Langsung evaluasi ulang poin untuk santri ini (synchronous)
        $student = User::findOrFail($studentId);
        $this->pointService->evaluateAutoPointsForStudent($student, $jenjangId);

        return response()->json(['success' => true]);
    }

    /**
     * Export seluruh data laporan poin seleksi ke Excel (tanpa paginasi).
     */
    public function exportExcel(Request $request)
    {
        $sessionUser    = session('user');
        $isAdminJenjang = $sessionUser && isset($sessionUser->assigned_jenjang_id) && $sessionUser->assigned_jenjang_id !== null;

        $jenjangId = $request->get('jenjang_id');
        if ($isAdminJenjang) {
            $jenjangId = $sessionUser->assigned_jenjang_id;
        }

        if (!$jenjangId) {
            abort(400, 'Jenjang ID diperlukan.');
        }

        $jenjang    = Jenjang::findOrFail($jenjangId);
        $categories = SeleksiPointCategory::with('rules')->where('jenjang_id', $jenjangId)->orderBy('id')->get();

        $query = User::with(['nomorPendaftaran', 'seleksiPoints', 'kategori'])
            ->whereHas('role', fn($q) => $q->where('name', 'Santri'))
            ->where('jenjang_id', $jenjangId)
            ->whereHas('tagihans', fn($q) => $q->whereIn('status', ['paid', 'settlement']));

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        $students = $query->select('users.*')
            ->selectSub(
                StudentSeleksiPoint::selectRaw('COALESCE(SUM(point), 0)')
                    ->whereColumn('student_id', 'users.id'),
                'total_point'
            )
            ->selectSub(
                StudentSeleksiStatus::select('status')
                    ->whereColumn('student_id', 'users.id')
                    ->where('jenjang_id', $jenjangId)
                    ->limit(1),
                'seleksi_status'
            )
            ->orderByDesc(
                StudentSeleksiPoint::selectRaw('COALESCE(SUM(point), 0)')
                    ->whereColumn('student_id', 'users.id')
            )
            ->get();

        // ── Build Spreadsheet ─────────────────────────────────────────
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Poin Seleksi');

        // Header styling
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1B6EC2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCCCCCC']]],
        ];

        // Build header row
        $col  = 1;
        $headers = ['No', 'No. Pendaftaran', 'Nama Lengkap', 'Kategori'];
        foreach ($categories as $cat) {
            $headers[] = $cat->name . ($cat->calculation_type === 'manual_input' ? ' (Manual)' : '');
        }
        $headers[] = 'Total Poin';
        $headers[] = 'Status Seleksi';

        foreach ($headers as $header) {
            $sheet->setCellValueByColumnAndRow($col, 1, $header);
            $col++;
        }

        $lastCol = $col - 1;
        $sheet->getStyle('A1:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastCol) . '1')
              ->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(36);

        // Data rows
        $rowNum = 2;
        foreach ($students as $idx => $student) {
            $studentPoints = $student->seleksiPoints->keyBy('category_id');

            $col = 1;
            $sheet->setCellValueByColumnAndRow($col++, $rowNum, $idx + 1);
            $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student->nomorPendaftaran?->nomor ?? '-');
            $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student->full_name);
            $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student->kategori?->kategori ?? '-');

            $totalPoin = 0;
            foreach ($categories as $cat) {
                $pt  = $studentPoints->get($cat->id);
                $val = $pt ? (int) $pt->point : 0;
                $totalPoin += $val;
                $sheet->setCellValueByColumnAndRow($col++, $rowNum, $val);
            }

            $sheet->setCellValueByColumnAndRow($col++, $rowNum, $totalPoin);
            $sheet->setCellValueByColumnAndRow($col++, $rowNum, match($student->seleksi_status) {
                'lolos' => 'Lolos',
                'gagal' => 'Gagal',
                default => '-',
            });

            // Alternate row color
            if ($rowNum % 2 === 0) {
                $sheet->getStyle('A' . $rowNum . ':' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastCol) . $rowNum)
                      ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0F6FF');
            }

            $rowNum++;
        }

        // Auto size columns
        for ($c = 1; $c <= $lastCol; $c++) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        // Cap column widths for readability
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(28);

        // Border all data
        if ($rowNum > 2) {
            $sheet->getStyle('A1:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastCol) . ($rowNum - 1))
                  ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        $filename = 'laporan-poin-seleksi-' . str_replace(' ', '-', strtolower($jenjang->jenjang)) . '-' . date('Ymd_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
