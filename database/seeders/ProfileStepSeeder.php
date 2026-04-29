<?php

namespace Database\Seeders;

use App\Models\ProfileStep;
use App\Models\ProfileJenjangStep;
use App\Models\Jenjang;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk profile_steps
 * 
 * Membuat default steps dan assign ke semua jenjang aktif
 */
class ProfileStepSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default steps (is_default = true)
        $steps = [
            [
                'step_slug' => 'unggah_berkas',
                'step_name' => 'Unggah Berkas',
                'step_description' => 'Unggah dokumen dan berkas yang diperlukan',
                'step_order' => 1,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'informasi_kesehatan',
                'step_name' => 'Informasi Kesehatan',
                'step_description' => 'Informasi kesehatan dan riwayat medis',
                'step_order' => 2,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'step_slug' => 'ukuran_seragam',
                'step_name' => 'Ukuran Seragam',
                'step_description' => 'Ukuran baju dan celana/rok untuk seragam',
                'step_order' => 3,
                'is_default' => true,
                'is_active' => true,
            ],
        ];

        foreach ($steps as $stepData) {
            ProfileStep::updateOrCreate(
                ['step_slug' => $stepData['step_slug']],
                $stepData
            );
        }

        // Optional: Assign default steps ke semua jenjang aktif
        // Ini memudahkan admin untuk customize per jenjang nanti
        $jenjangs = Jenjang::active()->get();
        $defaultSteps = ProfileStep::default()->active()->get();

        foreach ($jenjangs as $jenjang) {
            foreach ($defaultSteps as $step) {
                ProfileJenjangStep::updateOrCreate(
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
