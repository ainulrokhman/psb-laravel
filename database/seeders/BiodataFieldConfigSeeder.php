<?php

namespace Database\Seeders;

use App\Models\BiodataStep;
use App\Models\BiodataFieldConfig;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk biodata_field_configs
 * 
 * Membuat default field config berdasarkan behavior form saat ini
 * jenjang_id = NULL berarti default untuk semua jenjang
 */
class BiodataFieldConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get steps
        $santri1 = BiodataStep::where('step_slug', 'santri1')->first();
        $santri2 = BiodataStep::where('step_slug', 'santri2')->first();
        $santri3 = BiodataStep::where('step_slug', 'santri3')->first();
        $santri4 = BiodataStep::where('step_slug', 'santri4')->first();
        $santri5 = BiodataStep::where('step_slug', 'santri5')->first();
        $wali1 = BiodataStep::where('step_slug', 'wali1')->first();
        $wali2 = BiodataStep::where('step_slug', 'wali2')->first();
        $wali3 = BiodataStep::where('step_slug', 'wali3')->first();

        if (!$santri1 || !$santri2 || !$santri3 || !$santri4 || !$santri5 || !$wali1 || !$wali2 || !$wali3) {
            $this->command->error('Steps belum dibuat. Jalankan BiodataStepSeeder terlebih dahulu.');
            return;
        }

        // Santri1 - Kenalkan Dirimu
        $this->createFieldConfig($santri1->id, 'nik', 'NIK', 'text', true, true, 1, [
            'min' => 16,
            'max' => 16,
            'pattern' => 'numeric'
        ], null, 'Sesuaikan Dengan Kartu Keluarga');
        
        $this->createFieldConfig($santri1->id, 'fullname', 'Nama Lengkap', 'text', true, true, 2, [
            'max' => 255
        ], null, 'Sesuaikan Dengan Akte Kelahiran');
        
        $this->createFieldConfig($santri1->id, 'address', 'Tempat Tinggal', 'select', true, true, 3, [
            'max' => 255
        ], json_encode([
            ['value' => 'Tinggal Dengan Kedua Orang Tua', 'label' => 'Tinggal Dengan Kedua Orang Tua'],
            ['value' => 'Tinggal Dengan Ayah', 'label' => 'Tinggal Dengan Ayah'],
            ['value' => 'Tinggal Dengan Ibu', 'label' => 'Tinggal Dengan Ibu'],
            ['value' => 'Tinggal Sendiri', 'label' => 'Tinggal Sendiri'],
        ]), 'Pilih Sesuai Tempat Tinggal Saat Ini');
        
        $this->createFieldConfig($santri1->id, 'gender', 'Jenis Kelamin', 'select', true, true, 4, [
            'max' => 255
        ], json_encode([
            ['value' => 'Laki-laki', 'label' => 'Laki-laki'],
            ['value' => 'Perempuan', 'label' => 'Perempuan'],
        ]));
        
        $this->createFieldConfig($santri1->id, 'birthday', 'Tanggal Lahir', 'date', true, true, 5, [], null, 'Bulan / Tanggal / Tahun');
        
        $this->createFieldConfig($santri1->id, 'anak_ke', 'Anak Ke-', 'number', true, true, 6, [
            'min' => 1
        ]);
        
        $this->createFieldConfig($santri1->id, 'saudara_kandung', 'Jumlah Saudara Kandung', 'number', true, true, 7, [
            'min' => 0
        ], null, 'Tidak Termasuk Calon Peserta');
        
        $this->createFieldConfig($santri1->id, 'saudara_tiri', 'Jumlah Saudara Tiri', 'number', true, true, 8, [
            'min' => 0
        ]);
        
        $this->createFieldConfig($santri1->id, 'kewarganegaraan', 'Kewarganegaraan', 'select', false, true, 9, [
            'max' => 255
        ], json_encode([
            ['value' => 'WNI', 'label' => 'WNI'],
            ['value' => 'WNA', 'label' => 'WNA'],
        ]));
        
        $this->createFieldConfig($santri1->id, 'tempat_lahir', 'Tempat Lahir', 'text', false, true, 10, [
            'max' => 255
        ], null, 'Sesuaikan Dengan Akte Kelahiran');
        
        $this->createFieldConfig($santri1->id, 'email', 'Email', 'email', false, true, 11, [
            'pattern' => 'email'
        ]);

        // Santri2 - Jelaskan Keadaan Jasmanimu
        $this->createFieldConfig($santri2->id, 'bb', 'Berat Badan', 'number', true, true, 1, [
            'min' => 0
        ], null, 'Dalam Kilo Gram');
        
        $this->createFieldConfig($santri2->id, 'tb', 'Tinggi Badan', 'number', true, true, 2, [
            'min' => 0
        ], null, 'Dalam Centimeter');
        
        $this->createFieldConfig($santri2->id, 'gol', 'Golongan Darah', 'select', false, true, 3, [
            'max' => 10
        ], json_encode([
            ['value' => 'A', 'label' => 'A'],
            ['value' => 'B', 'label' => 'B'],
            ['value' => 'O', 'label' => 'O'],
            ['value' => 'AB', 'label' => 'AB'],
        ]));
        
        $this->createFieldConfig($santri2->id, 'riwayat', 'Riwayat Penyakit', 'textarea', false, true, 4, [
            'max' => 500
        ]);

        // Santri3 - Jelaskan Sekolah Asal Kamu
        $this->createFieldConfig($santri3->id, 'nisn', 'NISN', 'text', true, true, 1, [
            'size' => 10,
            'pattern' => 'numeric'
        ]);
        
        $this->createFieldConfig($santri3->id, 'sekolah', 'Asal Sekolah', 'text', true, true, 2, [
            'max' => 255
        ]);
        
        $this->createFieldConfig($santri3->id, 'sekolah_manual', 'Asal Sekolah (Manual)', 'text', false, true, 3, [
            'max' => 255
        ]);
        
        $this->createFieldConfig($santri3->id, 'npsn', 'NPSN', 'text', false, true, 4, [
            'max' => 255
        ]);

        // Santri4 - Nilai Rapor
        $this->createFieldConfig($santri4->id, 'rapor_bahasa_indonesia_sem1', 'Rapor Bahasa Indonesia Semester 1', 'number', true, true, 1, [
            'min' => 0,
            'max' => 100
        ]);
        
        $this->createFieldConfig($santri4->id, 'rapor_matematika_sem1', 'Rapor Matematika Semester 1', 'number', true, true, 2, [
            'min' => 0,
            'max' => 100
        ]);
        
        $this->createFieldConfig($santri4->id, 'rapor_ipa_sem1', 'Rapor IPA Semester 1', 'number', true, true, 3, [
            'min' => 0,
            'max' => 100
        ]);
        
        $this->createFieldConfig($santri4->id, 'rapor_bahasa_indonesia_sem2', 'Rapor Bahasa Indonesia Semester 2', 'number', true, true, 4, [
            'min' => 0,
            'max' => 100
        ]);
        
        $this->createFieldConfig($santri4->id, 'rapor_matematika_sem2', 'Rapor Matematika Semester 2', 'number', true, true, 5, [
            'min' => 0,
            'max' => 100
        ]);
        
        $this->createFieldConfig($santri4->id, 'rapor_ipa_sem2', 'Rapor IPA Semester 2', 'number', true, true, 6, [
            'min' => 0,
            'max' => 100
        ]);

        // Santri5 - Informasi Saudara Kandung
        for ($i = 1; $i <= 5; $i++) {
            $order = ($i - 1) * 4 + 1;
            $this->createFieldConfig($santri5->id, "saudara_{$i}_nama", "Nama Saudara {$i}", 'text', false, true, $order, [
                'max' => 255
            ]);
            
            $this->createFieldConfig($santri5->id, "saudara_{$i}_jenjang", "Jenjang Saudara {$i}", 'select', false, true, $order + 1, [
                'max' => 255
            ]);
            
            $this->createFieldConfig($santri5->id, "saudara_{$i}_sekolah", "Sekolah Saudara {$i}", 'text', false, true, $order + 2, [
                'max' => 255
            ]);
            
            $this->createFieldConfig($santri5->id, "saudara_{$i}_status", "Status Saudara {$i}", 'select', false, true, $order + 3, [
                'max' => 255
            ], json_encode([
                ['value' => 'Ada', 'label' => 'Ada'],
                ['value' => 'Wafat', 'label' => 'Wafat'],
            ]));
        }

        // Wali1, Wali2, Wali3 - Data Wali
        // Field wali akan di-handle oleh service yang sudah ada
        // Untuk sekarang, kita buat field config untuk wali juga
        $waliFields = [
            ['field_name' => 'nama', 'field_label' => 'Nama Lengkap', 'is_required' => true, 'field_order' => 1],
            ['field_name' => 'pekerjaan', 'field_label' => 'Pekerjaan', 'is_required' => true, 'field_order' => 2],
            ['field_name' => 'tempat_lahir', 'field_label' => 'Tempat Lahir', 'is_required' => true, 'field_order' => 3],
            ['field_name' => 'tanggal_lahir', 'field_label' => 'Tanggal Lahir', 'is_required' => true, 'field_order' => 4],
            ['field_name' => 'tempat_tinggal', 'field_label' => 'Tempat Tinggal', 'is_required' => true, 'field_order' => 5],
            ['field_name' => 'penghasilan', 'field_label' => 'Penghasilan', 'is_required' => true, 'field_order' => 6],
            ['field_name' => 'jabatan', 'field_label' => 'Jabatan', 'is_required' => false, 'field_order' => 7],
            ['field_name' => 'instansi', 'field_label' => 'Instansi', 'is_required' => false, 'field_order' => 8],
            ['field_name' => 'status', 'field_label' => 'Status', 'is_required' => false, 'field_order' => 9],
            ['field_name' => 'pendidikan', 'field_label' => 'Pendidikan', 'is_required' => false, 'field_order' => 10],
            ['field_name' => 'handpone', 'field_label' => 'No Handphone', 'is_required' => false, 'field_order' => 11],
            ['field_name' => 'tanggungan', 'field_label' => 'Tanggungan', 'is_required' => false, 'field_order' => 12],
        ];

        foreach ([$wali1, $wali2, $wali3] as $waliStep) {
            foreach ($waliFields as $field) {
                $this->createFieldConfig(
                    $waliStep->id,
                    $field['field_name'],
                    $field['field_label'],
                    'text',
                    $field['is_required'],
                    true,
                    $field['field_order'],
                    ['max' => 255]
                );
            }
        }
    }

    /**
     * Helper untuk create field config
     */
    private function createFieldConfig(
        int $stepId,
        string $fieldName,
        string $fieldLabel,
        string $fieldType,
        bool $isRequired,
        bool $isVisible,
        int $fieldOrder,
        array $validationRules = [],
        ?string $options = null,
        ?string $tooltip = null
    ): void {
        BiodataFieldConfig::updateOrCreate(
            [
                'jenjang_id' => null, // Default untuk semua jenjang
                'step_id' => $stepId,
                'field_name' => $fieldName,
            ],
            [
                'field_label' => $fieldLabel,
                'field_type' => $fieldType,
                'is_required' => $isRequired,
                'is_visible' => $isVisible,
                'validation_rules' => !empty($validationRules) ? $validationRules : null,
                'field_order' => $fieldOrder,
                'options' => $options,
                'tooltip' => $tooltip,
            ]
        );
    }
}

