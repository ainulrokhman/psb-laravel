<?php

namespace Database\Seeders;

use App\Models\BiodataStep;
use App\Models\BiodataJenjangStep;
use App\Models\Jenjang;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk biodata_steps
 * 
 * Membuat default steps dan assign ke semua jenjang aktif
 */
class BiodataStepSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default steps (is_default = true)
        $steps = [
            [
                'step_slug' => 'santri1',
                'step_name' => 'Kenalkan Dirimu',
                'step_description' => 'Data Pribadi Calon Santri',
                'step_category' => 'santri',
                'step_order' => 1,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'santri2',
                'step_name' => 'Jelaskan Keadaan Jasmanimu',
                'step_description' => 'Data Kesehatan Calon Santri',
                'step_category' => 'santri',
                'step_order' => 2,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'santri3',
                'step_name' => 'Jelaskan Sekolah Asal Kamu',
                'step_description' => 'Data Pendidikan Calon Santri',
                'step_category' => 'santri',
                'step_order' => 3,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'santri4',
                'step_name' => 'Nilai Rapor',
                'step_description' => 'Nilai Rapor Calon Santri',
                'step_category' => 'santri',
                'step_order' => 4,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'santri5',
                'step_name' => 'Informasi Saudara Kandung',
                'step_description' => 'Data Saudara Kandung Calon Santri',
                'step_category' => 'santri',
                'step_order' => 5,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'wali1',
                'step_name' => 'Data Ayah',
                'step_description' => 'Data Ayah Calon Santri',
                'step_category' => 'wali',
                'step_order' => 1,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'wali2',
                'step_name' => 'Data Ibu',
                'step_description' => 'Data Ibu Calon Santri',
                'step_category' => 'wali',
                'step_order' => 2,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'wali3',
                'step_name' => 'Data Wali',
                'step_description' => 'Data Wali Calon Santri',
                'step_category' => 'wali',
                'step_order' => 3,
                'is_default' => true,
                'is_active' => true,
            ],
        ];

        foreach ($steps as $stepData) {
            BiodataStep::updateOrCreate(
                ['step_slug' => $stepData['step_slug']],
                $stepData
            );
        }

        // Optional: Assign default steps ke semua jenjang aktif
        // Ini memudahkan admin untuk customize per jenjang nanti
        $jenjangs = Jenjang::active()->get();
        $defaultSteps = BiodataStep::default()->active()->get();

        foreach ($jenjangs as $jenjang) {
            foreach ($defaultSteps as $step) {
                BiodataJenjangStep::updateOrCreate(
                    [
                        'jenjang_id' => $jenjang->id,
                        'step_id' => $step->id,
                    ],
                    [
                        'step_order' => $step->step_order,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}

