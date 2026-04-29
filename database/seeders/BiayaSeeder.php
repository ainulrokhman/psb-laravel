<?php

namespace Database\Seeders;

use App\Models\BayaItem;
use App\Models\BayaJenis;
use Illuminate\Database\Seeder;

class BiayaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        BayaJenis::truncate();
        BayaItem::truncate();

        // Create BayaItem records based on current database
        $bayaItems = [
            ['name' => 'SPP'],
            ['name' => 'SOP Bulan Juli 2026'],
            ['name' => 'Biaya Seragam dan Kegiatan Sekolah 1 Tahun'],
            ['name' => 'Sumbangan Pengembangan Institusi Rp. 4.850.000,- (DISKON Rp. 850.000,-)'],
            ['name' => 'Uang Makan 1 Semester (Dibayarkan setiap tanggal 1 Juli dan 1 Januari)'],
        ];

        foreach ($bayaItems as $item) {
            BayaItem::create($item);
        }

        // Create BayaJenis records based on current database
        $bayaJenisData = [
            [
                'biaya_item_id' => 1,
                'category' => 'SPP',
                'group' => 'Semua Gender',
                'nominal' => 1215000,
                'jenjang_id' => null,
            ],
            [
                'biaya_item_id' => 2,
                'category' => 'DU',
                'group' => 'Semua Gender',
                'nominal' => 1215000,
                'jenjang_id' => null,
            ],
            [
                'biaya_item_id' => 3,
                'category' => 'DU',
                'group' => 'Laki-laki',
                'nominal' => 9585000,
                'jenjang_id' => null,
            ],
            [
                'biaya_item_id' => 3,
                'category' => 'DU',
                'group' => 'Perempuan',
                'nominal' => 9801000,
                'jenjang_id' => null,
            ],
            [
                'biaya_item_id' => 4,
                'category' => 'DU',
                'group' => 'Semua Gender',
                'nominal' => 4000000,
                'jenjang_id' => null,
            ],
        ];

        foreach ($bayaJenisData as $jenis) {
            BayaJenis::create($jenis);
        }
    }
}
