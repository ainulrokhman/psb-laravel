<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\User;
use App\Models\UserReferralCode;
use App\Models\ReferralActivity;

class ImportStaffController extends Controller
{

    /**
     * Get default role ID for Staff
     */
    private function getDefaultRoleId()
    {
        return DB::table('roles')->where('name', 'Staff')->value('id');
    }

    /**
     * Generate unique referral code for staff
     */
    private function generateStaffReferralCode($userId)
    {
        do {
            $code = 'STAFF' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (UserReferralCode::where('referral_code', $code)->exists());

        UserReferralCode::create([
            'user_id' => $userId,
            'referral_code' => $code,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Log activity
        ReferralActivity::create([
            'user_id' => $userId,
            'activity_type' => 'code_generated',
            'description' => "Referral code {$code} generated for staff",
            'referral_code' => $code,
            'metadata' => json_encode(['auto_generated' => true, 'staff_import' => true]),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return $code;
    }

    public function index()
    {
        return view('admin.import-staff');
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'excel_file' => 'required|file|mimes:xlsx,xls|max:2048'
        ], [
            'excel_file.required' => 'File Excel harus diupload',
            'excel_file.mimes' => 'File harus berupa Excel (.xlsx atau .xls)',
            'excel_file.max' => 'Ukuran file maksimal 2MB'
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
                if (count($row) < 2) {
                    $errors[] = "Baris {$rowNumber}: Data tidak lengkap (minimal 2 kolom)";
                    continue;
                }

                $namaStaff = trim($row[0] ?? '');
                $noHpStaff = trim($row[1] ?? '');

                // Validasi field wajib
                if (empty($namaStaff)) {
                    $errors[] = "Baris {$rowNumber}: Nama staff tidak boleh kosong";
                    continue;
                }

                if (empty($noHpStaff)) {
                    $errors[] = "Baris {$rowNumber}: No. HP staff tidak boleh kosong";
                    continue;
                }

                // Cek apakah phone sudah ada
                $existingUser = DB::table('users')->where('phone', $noHpStaff)->first();
                if ($existingUser) {
                    $errors[] = "Baris {$rowNumber}: No. telepon {$noHpStaff} sudah terdaftar";
                    continue;
                }

                try {
                    // Ambil role_id untuk Staff
                    $roleId = $this->getDefaultRoleId();
                    if (!$roleId) {
                        $errors[] = "Baris {$rowNumber}: Role 'Staff' tidak ditemukan di database";
                        continue;
                    }

                    // Insert ke tabel users
                    $userId = DB::table('users')->insertGetId([
                        'role_id' => $roleId,
                        'full_name' => $namaStaff,
                        'phone' => $noHpStaff,
                        'email' => '',
                        'nik' => '',
                        'jenis_kelamin' => 'Laki-laki', // Default
                        'tempat_tinggal' => '',
                        'tanggal_lahir' => '1990-01-01', // Default date
                        'tempat_lahir' => '',
                        'kewarganegaraan' => 'WNI',
                        'provinsi' => '',
                        'kab_kota' => '',
                        'kecamatan' => '',
                        'kelurahan' => '',
                        'nisn' => '',
                        'npsn' => '',
                        'asal_sekolah' => '',
                        'jenjang_id' => 1, // Default
                        'kategori_id' => 1, // Default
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

                    // Generate referral code untuk staff
                    $referralCode = $this->generateStaffReferralCode($userId);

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

            return redirect()->back()->with('success', "Berhasil mengimport {$imported} data staff!");
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set header
        $sheet->setCellValue('A1', 'NAMA STAFF');
        $sheet->setCellValue('B1', 'No. HP');

        // Set contoh data
        $sheet->setCellValue('A2', 'Contoh: Ahmad Rizki');
        $sheet->setCellValue('B2', '081234567890');

        $sheet->setCellValue('A3', 'Contoh: Siti Aminah');
        $sheet->setCellValue('B3', '081234567891');

        $filename = 'template_import_staff_' . date('Y-m-d_H-i-s') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }
}
