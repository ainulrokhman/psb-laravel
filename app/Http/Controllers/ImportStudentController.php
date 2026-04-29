<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportStudentController extends Controller
{
    /**
     * Get default jenjang ID (first active jenjang)
     */
    private function getDefaultJenjangId()
    {
        return DB::table('jenjangs')->where('is_active', true)->value('id') ?? 1;
    }

    /**
     * Get default kategori ID (first kategori)
     */
    private function getDefaultKategoriId()
    {
        return DB::table('kategoris')->value('id') ?? 1;
    }

    public function index()
    {
        // Ambil data jenjang dan kategori untuk form select
        $jenjangs = DB::table('jenjangs')->orderBy('jenjang')->get();
        $kategoris = DB::table('kategoris')->orderBy('kategori')->get();

        return view('admin.import-student', compact('jenjangs', 'kategoris'));
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'excel_file' => 'required|file|mimes:xlsx,xls|max:2048',
            'jenjang_id' => 'required|exists:jenjangs,id',
            'kategori_id' => 'required|exists:kategoris,id',
            'asal_sekolah' => 'nullable|string|max:255',
            'npsn' => 'nullable|string|max:20'
        ], [
            'excel_file.required' => 'File Excel harus diupload',
            'excel_file.mimes' => 'File harus berupa Excel (.xlsx atau .xls)',
            'excel_file.max' => 'Ukuran file maksimal 2MB',
            'jenjang_id.required' => 'Jenjang harus dipilih',
            'jenjang_id.exists' => 'Jenjang yang dipilih tidak valid',
            'kategori_id.required' => 'Kategori harus dipilih',
            'kategori_id.exists' => 'Kategori yang dipilih tidak valid',
            'asal_sekolah.max' => 'Nama sekolah maksimal 255 karakter',
            'npsn.max' => 'NPSN maksimal 20 karakter'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $file = $request->file('excel_file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            // Skip header row (row 1)
            $data = array_slice($rows, 1);

            $imported = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($data as $index => $row) {
                $rowNumber = $index + 2; // +2 karena skip header dan array dimulai dari 0

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                // Validasi data per baris
                if (count($row) < 4) {
                    $errors[] = "Baris {$rowNumber}: Data tidak lengkap (minimal 4 kolom)";
                    continue;
                }

                $namaPeserta = trim($row[0] ?? '');
                $jenisKelamin = trim($row[1] ?? '');
                $namaOrangTua = trim($row[2] ?? '');
                $noTlpOrangTua = trim($row[3] ?? '');

                // Validasi field wajib
                if (empty($namaPeserta)) {
                    $errors[] = "Baris {$rowNumber}: Nama peserta didik tidak boleh kosong";
                    continue;
                }

                if (empty($jenisKelamin)) {
                    $errors[] = "Baris {$rowNumber}: Jenis kelamin tidak boleh kosong";
                    continue;
                }

                if (!in_array($jenisKelamin, ['L', 'P', 'Laki-laki', 'Perempuan'])) {
                    $errors[] = "Baris {$rowNumber}: Jenis kelamin harus L/P atau Laki-laki/Perempuan";
                    continue;
                }

                if (empty($noTlpOrangTua)) {
                    $errors[] = "Baris {$rowNumber}: No. Tlp orang tua tidak boleh kosong";
                    continue;
                }

                // Normalisasi jenis kelamin
                $jenisKelamin = in_array($jenisKelamin, ['L', 'Laki-laki']) ? 'Laki-laki' : 'Perempuan';

                // Cek apakah phone sudah ada
                $existingUser = DB::table('users')->where('phone', $noTlpOrangTua)->first();
                if ($existingUser) {
                    $errors[] = "Baris {$rowNumber}: No. telepon {$noTlpOrangTua} sudah terdaftar";
                    continue;
                }

                try {
                    // Ambil role_id untuk Santri
                    $roleId = DB::table('roles')->where('name', 'Santri')->value('id');
                    if (!$roleId) {
                        $errors[] = "Baris {$rowNumber}: Role 'Santri' tidak ditemukan di database";
                        continue;
                    }

                    // Ambil jenjang dan kategori dari form
                    $jenjangId = $request->jenjang_id;
                    $kategoriId = $request->kategori_id;
                    $asalSekolah = $request->asal_sekolah ?? '';
                    $npsn = $request->npsn ?? '';

                    // Insert ke tabel users
                    $userId = DB::table('users')->insertGetId([
                        'role_id' => $roleId,
                        'full_name' => $namaPeserta,
                        'phone' => $noTlpOrangTua,
                        'email' => '',
                        'nik' => '',
                        'jenis_kelamin' => $jenisKelamin,
                        'tempat_tinggal' => '',
                        'tanggal_lahir' => '2000-01-01', // Default date
                        'tempat_lahir' => '',
                        'kewarganegaraan' => 'WNI',
                        'provinsi' => '',
                        'kab_kota' => '',
                        'kecamatan' => '',
                        'kelurahan' => '',
                        'nisn' => '',
                        'npsn' => $npsn,
                        'asal_sekolah' => $asalSekolah,
                        'jenjang_id' => $jenjangId,
                        'kategori_id' => $kategoriId,
                        'anak_ke' => 1,
                        'saudara_kandung' => 0,
                        'saudara_tiri' => 0,
                        'berat_badan' => 0,
                        'tinggi_badan' => 0,
                        'golongan_darah' => '',
                        'riwayat_penyakit' => '',
                        'photo' => '',
                        'pin' => '123456',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    // Insert ke tabel walis (orang tua)
                    if (!empty($namaOrangTua)) {
                        DB::table('walis')->insert([
                            'type' => 'ayah',
                            'user_id' => $userId,
                            'nama' => $namaOrangTua,
                            'no_hp' => $noTlpOrangTua,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }

                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Baris {$rowNumber}: Error - " . $e->getMessage();
                }
            }

            if (!empty($errors)) {
                DB::rollback();
                return redirect()->back()->with('error', 'Import gagal. Error: ' . implode(', ', $errors));
            }

            DB::commit();

            return redirect()->back()->with('success', "Berhasil mengimport {$imported} data siswa!");
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        $template = [
            ['NAMA PESERTA DIDIK', 'L/P', 'NAMA ORANG TUA', 'No. Tlp Orangtua'],
            ['Contoh: Ahmad Rizki', 'L', 'Budi Santoso', '081234567890'],
            ['Contoh: Siti Aminah', 'P', 'Siti Rahayu', '081234567891']
        ];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set header
        $sheet->setCellValue('A1', 'NAMA PESERTA DIDIK');
        $sheet->setCellValue('B1', 'L/P');
        $sheet->setCellValue('C1', 'NAMA ORANG TUA');
        $sheet->setCellValue('D1', 'No. Tlp Orangtua');

        // Set contoh data
        $sheet->setCellValue('A2', 'Contoh: Ahmad Rizki');
        $sheet->setCellValue('B2', 'L');
        $sheet->setCellValue('C2', 'Budi Santoso');
        $sheet->setCellValue('D2', '081234567890');

        $sheet->setCellValue('A3', 'Contoh: Siti Aminah');
        $sheet->setCellValue('B3', 'P');
        $sheet->setCellValue('C3', 'Siti Rahayu');
        $sheet->setCellValue('D3', '081234567891');

        $filename = 'template_import_siswa_' . date('Y-m-d_H-i-s') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }
}
