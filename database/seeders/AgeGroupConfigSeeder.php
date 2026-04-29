<?php

namespace Database\Seeders;

use App\Models\AgeGroupConfig;
use App\Models\Jenjang;
use Illuminate\Database\Seeder;

class AgeGroupConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Cari jenjang PAUD (sesuaikan dengan data yang ada)
        $paudJenjangs = Jenjang::whereHas('jenjangKategori', function($query) {
            $query->where('kategori', 'like', '%PAUD%');
        })->get();

        if ($paudJenjangs->isEmpty()) {
            $this->command->warn('Tidak ada jenjang PAUD ditemukan. Seeder akan di-skip.');
            return;
        }

        foreach ($paudJenjangs as $jenjang) {
            // KB: 2 - 3 tahun 11 bulan (24 - 47 bulan)
            AgeGroupConfig::firstOrCreate(
                [
                    'jenjang_id' => $jenjang->id,
                    'group_name' => 'KB',
                ],
                [
                    'min_age_months' => 24,
                    'max_age_months' => 47,
                    'order' => 1,
                    'is_active' => true,
                ]
            );

            // TK A: 4 - 4 tahun 11 bulan (48 - 59 bulan)
            AgeGroupConfig::firstOrCreate(
                [
                    'jenjang_id' => $jenjang->id,
                    'group_name' => 'TK A',
                ],
                [
                    'min_age_months' => 48,
                    'max_age_months' => 59,
                    'order' => 2,
                    'is_active' => true,
                ]
            );

            // TK B: 5 - 6 tahun (60 - 72 bulan)
            AgeGroupConfig::firstOrCreate(
                [
                    'jenjang_id' => $jenjang->id,
                    'group_name' => 'TK B',
                ],
                [
                    'min_age_months' => 60,
                    'max_age_months' => 72,
                    'order' => 3,
                    'is_active' => true,
                ]
            );

            $this->command->info("Konfigurasi kelompok usia untuk {$jenjang->jenjang} berhasil dibuat.");
        }
    }
}
