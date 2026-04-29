<?php

namespace App\Http\Controllers;

use App\Models\Tagihan;
use App\Models\Jenjang;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class LaporanPendapatanController extends Controller
{
    use JenjangFilterable;

    public function __construct()
    {
        $this->middleware(['web', 'check.session']);
    }

    /**
     * Display laporan pendapatan (Only for Super Admin)
     */
    public function index()
    {
        // Check if user is admin jenjang - block access
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            abort(403, 'Akses ditolak. Fitur ini hanya untuk Super Administrator.');
        }

        // Get pendapatan formulir per jenjang (no date filter on initial load)
        $pendapatanFormulir = $this->getPendapatanByJenjang('formulir', null, null);

        // Get pendapatan daftar ulang per jenjang (no date filter on initial load)
        $pendapatanDaftarUlang = $this->getPendapatanByJenjang('term', null, null);

        $data = [
            'page_title' => 'Laporan Pendapatan',
            'pendapatan_formulir' => $pendapatanFormulir,
            'pendapatan_daftar_ulang' => $pendapatanDaftarUlang,
        ];

        return view('admin.laporan-pendapatan', $data);
    }

    /**
     * Get data via AJAX (Only for Super Admin)
     */
    public function getData(Request $request)
    {
        // Check if user is admin jenjang - block access
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Fitur ini hanya untuk Super Administrator.'
            ], 403);
        }

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        // Get pendapatan formulir per jenjang
        $pendapatanFormulir = $this->getPendapatanByJenjang('formulir', $startDate, $endDate);

        // Get pendapatan daftar ulang per jenjang
        $pendapatanDaftarUlang = $this->getPendapatanByJenjang('term', $startDate, $endDate);

        return response()->json([
            'success' => true,
            'pendapatan_formulir' => $pendapatanFormulir,
            'pendapatan_daftar_ulang' => $pendapatanDaftarUlang,
        ]);
    }

    /**
     * Get pendapatan by jenjang and item type
     */
    private function getPendapatanByJenjang($itemType, $startDate = null, $endDate = null)
    {
        // Get pendapatan data with LEFT JOIN
        $pendapatanData = DB::table('jenjangs')
            ->leftJoin('users', 'jenjangs.id', '=', 'users.jenjang_id')
            ->leftJoin('tagihans', function ($join) use ($itemType, $startDate, $endDate) {
                $join->on('users.id', '=', 'tagihans.user_id')
                    ->where('tagihans.item_type', '=', $itemType)
                    ->where('tagihans.status', '=', 'settlement');

                // Filter by date range if provided
                if ($startDate) {
                    $join->whereDate('tagihans.settlement_time', '>=', $startDate);
                }
                if ($endDate) {
                    $join->whereDate('tagihans.settlement_time', '<=', $endDate);
                }
            })
            ->select(
                'jenjangs.id as jenjang_id',
                'jenjangs.jenjang',
                DB::raw('COUNT(DISTINCT CASE WHEN tagihans.id IS NOT NULL THEN tagihans.user_id END) as jumlah_siswa'),
                DB::raw('COALESCE(SUM(tagihans.amount), 0) as total_pendapatan')
            )
            // ->where('jenjangs.is_active', true)
            ->groupBy('jenjangs.id', 'jenjangs.jenjang')
            ->orderBy('jenjangs.jenjang', 'asc');

        $result = $pendapatanData->get();

        // Calculate subtotal
        $subtotal = [
            'jumlah_siswa' => $result->sum('jumlah_siswa'),
            'total_pendapatan' => $result->sum('total_pendapatan'),
        ];

        return [
            'data' => $result,
            'subtotal' => $subtotal,
        ];
    }

    /**
     * Export laporan pendapatan to Excel
     */
    public function exportExcel(Request $request)
    {
        try {
            // Check if user is admin jenjang - block access
            $adminJenjangId = $this->getAdminJenjangId();
            if ($adminJenjangId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Fitur ini hanya untuk Super Administrator.'
                ], 403);
            }

            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');

            // Get pendapatan data
            $pendapatanFormulir = $this->getPendapatanByJenjang('formulir', $startDate, $endDate);
            $pendapatanDaftarUlang = $this->getPendapatanByJenjang('term', $startDate, $endDate);

            // Create spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Pendapatan');

            // Set header information
            $row = 1;
            $sheet->setCellValue('A' . $row, 'LAPORAN PENDAPATAN');
            $sheet->mergeCells('A' . $row . ':D' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['rgb' => '000000'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ]);
            $row++;

            // Add period info if filtered
            if ($startDate && $endDate) {
                $periodText = 'Periode: ' . date('d/m/Y', strtotime($startDate)) . ' - ' . date('d/m/Y', strtotime($endDate));
                $sheet->setCellValue('A' . $row, $periodText);
                $sheet->mergeCells('A' . $row . ':D' . $row);
                $sheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['italic' => true],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $row++;
            }

            $row++; // Empty row

            // PENDAPATAN FORMULIR
            $sheet->setCellValue('A' . $row, 'PENDAPATAN FORMULIR');
            $sheet->mergeCells('A' . $row . ':D' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $row++;

            // Headers for Formulir
            $headers = ['#', 'Jenjang', 'Jumlah Siswa', 'Total'];
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . $row, $header);
                $col++;
            }
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '5B9BD5'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;

            // Data for Formulir
            $startDataRow = $row;
            foreach ($pendapatanFormulir['data'] as $index => $item) {
                $sheet->setCellValue('A' . $row, $index + 1);
                $sheet->setCellValue('B' . $row, $item->jenjang);
                $sheet->setCellValue('C' . $row, $item->jumlah_siswa);
                $sheet->setCellValue('D' . $row, 'Rp ' . number_format($item->total_pendapatan, 0, ',', '.'));

                // Style data rows
                $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Alternate row colors
                if ($row % 2 == 0) {
                    $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F2F2F2'],
                        ],
                    ]);
                }
                $row++;
            }

            // Subtotal for Formulir
            $sheet->setCellValue('A' . $row, 'Subtotal');
            $sheet->mergeCells('A' . $row . ':B' . $row);
            $sheet->setCellValue('C' . $row, $pendapatanFormulir['subtotal']['jumlah_siswa']);
            $sheet->setCellValue('D' . $row, 'Rp ' . number_format($pendapatanFormulir['subtotal']['total_pendapatan'], 0, ',', '.'));
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row += 2; // Empty row

            // PENDAPATAN DAFTAR ULANG
            $sheet->setCellValue('A' . $row, 'PENDAPATAN DAFTAR ULANG');
            $sheet->mergeCells('A' . $row . ':D' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '70AD47'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $row++;

            // Headers for Daftar Ulang
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . $row, $header);
                $col++;
            }
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '92D050'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;

            // Data for Daftar Ulang
            foreach ($pendapatanDaftarUlang['data'] as $index => $item) {
                $sheet->setCellValue('A' . $row, $index + 1);
                $sheet->setCellValue('B' . $row, $item->jenjang);
                $sheet->setCellValue('C' . $row, $item->jumlah_siswa);
                $sheet->setCellValue('D' . $row, 'Rp ' . number_format($item->total_pendapatan, 0, ',', '.'));

                // Style data rows
                $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                // Alternate row colors
                if ($row % 2 == 0) {
                    $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F2F2F2'],
                        ],
                    ]);
                }
                $row++;
            }

            // Subtotal for Daftar Ulang
            $sheet->setCellValue('A' . $row, 'Subtotal');
            $sheet->mergeCells('A' . $row . ':B' . $row);
            $sheet->setCellValue('C' . $row, $pendapatanDaftarUlang['subtotal']['jumlah_siswa']);
            $sheet->setCellValue('D' . $row, 'Rp ' . number_format($pendapatanDaftarUlang['subtotal']['total_pendapatan'], 0, ',', '.'));
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '70AD47'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row += 2; // Empty row

            // GRAND TOTAL
            $grandTotal = $pendapatanFormulir['subtotal']['total_pendapatan'] + $pendapatanDaftarUlang['subtotal']['total_pendapatan'];
            $sheet->setCellValue('A' . $row, 'GRAND TOTAL PENDAPATAN');
            $sheet->mergeCells('A' . $row . ':C' . $row);
            $sheet->setCellValue('D' . $row, 'Rp ' . number_format($grandTotal, 0, ',', '.'));
            $sheet->getStyle('A' . $row . ':D' . $row)->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFC000'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);

            // Set column widths
            $sheet->getColumnDimension('A')->setWidth(8);
            $sheet->getColumnDimension('B')->setWidth(30);
            $sheet->getColumnDimension('C')->setWidth(15);
            $sheet->getColumnDimension('D')->setWidth(20);

            // Generate filename
            $filename = 'Laporan_Pendapatan_' . date('Y-m-d_H-i-s') . '.xlsx';
            if ($startDate && $endDate) {
                $filename = 'Laporan_Pendapatan_' . date('Ymd', strtotime($startDate)) . '-' . date('Ymd', strtotime($endDate)) . '.xlsx';
            }

            // Create writer and output
            $writer = new Xlsx($spreadsheet);
            $tempFile = tempnam(sys_get_temp_dir(), 'excel_export_');
            $writer->save($tempFile);

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error('Export Excel Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }
}
