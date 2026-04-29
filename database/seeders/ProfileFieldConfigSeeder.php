<?php

namespace Database\Seeders;

use App\Models\ProfileStep;
use App\Models\ProfileFieldConfig;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk profile_field_configs
 *
 * Membuat default field config untuk lengkapi profile
 * jenjang_id = NULL berarti default untuk semua jenjang
 */
class ProfileFieldConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get steps
        $unggahBerkasStep = ProfileStep::where('step_slug', 'unggah_berkas')->first();
        $informasiKesehatanStep = ProfileStep::where('step_slug', 'informasi_kesehatan')->first();
        $ukuranSeragamStep = ProfileStep::where('step_slug', 'ukuran_seragam')->first();

        if (!$unggahBerkasStep || !$informasiKesehatanStep || !$ukuranSeragamStep) {
            $this->command->error('Steps belum dibuat. Jalankan ProfileStepSeeder terlebih dahulu.');
            return;
        }

        // ========== UNGGAH BERKAS ==========
        $this->createFieldConfig($unggahBerkasStep->id, 'upload_kk', 'Upload Kartu Keluarga (KK)', 'file', true, true, 1, [
            'mimes' => 'pdf,jpg,jpeg,png',
            'max_size' => 5120
        ], null, 'Format: PDF, JPG, PNG. Maksimal 5MB');

        $this->createFieldConfig($unggahBerkasStep->id, 'upload_akte', 'Upload Akte Kelahiran', 'file', true, true, 2, [
            'mimes' => 'pdf,jpg,jpeg,png',
            'max_size' => 5120
        ], null, 'Format: PDF, JPG, PNG. Maksimal 5MB');

        $this->createFieldConfig($unggahBerkasStep->id, 'upload_nisn', 'Upload NISN', 'file', true, true, 3, [
            'mimes' => 'pdf,jpg,jpeg,png',
            'max_size' => 5120
        ], null, 'Format: PDF, JPG, PNG. Maksimal 5MB');

        $this->createFieldConfig($unggahBerkasStep->id, 'upload_foto', 'Upload Foto', 'file', true, true, 4, [
            'mimes' => 'jpg,jpeg,png',
            'max_size' => 2048
        ], null, 'Format: JPG, PNG. Maksimal 2MB');

        $this->createFieldConfig($unggahBerkasStep->id, 'upload_piagam', 'Upload Piagam', 'file', false, true, 5, [
            'mimes' => 'pdf,jpg,jpeg,png',
            'max_size' => 5120
        ], null, 'Format: PDF, JPG, PNG. Maksimal 5MB');

        $this->createFieldConfig($unggahBerkasStep->id, 'upload_munaqosyah_ummi', 'Upload Munaqosyah Ummi', 'file', false, true, 6, [
            'mimes' => 'pdf,jpg,jpeg,png',
            'max_size' => 5120
        ], null, 'Format: PDF, JPG, PNG. Maksimal 5MB');

        $this->createFieldConfig($unggahBerkasStep->id, 'upload_tahfiz', 'Upload Tahfiz', 'file', false, true, 7, [
            'mimes' => 'pdf,jpg,jpeg,png',
            'max_size' => 5120
        ], null, 'Format: PDF, JPG, PNG. Maksimal 5MB');

        // ========== INFORMASI KESEHATAN ==========
        $this->createFieldConfig($informasiKesehatanStep->id, 'alergi_makanan', '1. Apakah mempunyai alergi makanan? Jika "Ya" tuliskan!', 'textarea', false, true, 1, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'alergi_obat', '2. Apakah mempunyai alergi obat? Jika "Ya" tuliskan!', 'textarea', false, true, 2, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'mengigau', '3. Apakah mengigau? (Suara/berjalan) Jika "Ya" tuliskan!', 'textarea', false, true, 3, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'merokok', '4. Apakah merokok? Jika "Ya" mulai kapan merokok? Jika "Ya" tuliskan!', 'textarea', false, true, 4, [
            'max' => 500
        ], null, 'Jika tidak merokok, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'penyakit_bawaan', '5. Apakah mempunyai penyakit bawaan? Jika "Ya" tuliskan!', 'textarea', false, true, 5, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'penyakit_pernah_diderita', '6. Sebutkan penyakit yang pernah diderita. Jika "Ya" tuliskan!', 'textarea', false, true, 6, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'penyakit_sedang_diderita', '7. Apakah ada penyakit yang sedang diderita saat ini? Jika "Ya" tuliskan!', 'textarea', false, true, 7, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'cedera', '8. Apakah pernah mengalami cedera? Jika "Ya" tuliskan!', 'textarea', false, true, 8, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'masalah_tulang', '9. Apakah mempunyai masalah tulang? (contoh: skoliosis, dll) Jika "Ya" tuliskan!', 'textarea', false, true, 9, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'riwayat_flek_tbc', '10. Apakah mempunyai riwayat Flek/TBC? Jika "Ya" tuliskan! Kapan? Pengobatan berapa lama? Adakah kekambuhan berulang?', 'textarea', false, true, 10, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'masalah_gigi', '11. Apakah mempunyai masalah gigi? Jika "Ya" tuliskan! (gigi berlubang/Karies dan masalah gigi lainnya)', 'textarea', false, true, 11, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'masalah_mata', '12. Apakah mempunyai masalah mata? Jika "Ya" tuliskan! (Jika menggunakan kacamata sertakan: masalah mata apa?/ minus berapa?/ Plus? dan sejak kapan menggunakan kacamata)', 'textarea', false, true, 12, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'masalah_telinga', '13. Apakah mempunyai masalah telinga? Jika "Ya" tuliskan!', 'textarea', false, true, 13, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'masalah_rambut', '14. Apakah mempunyai masalah rambut? Jika "Ya" tuliskan! (Contoh: kutuan, rambut rontok, ketombe, dll)', 'textarea', false, true, 14, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'penyakit_kulit', '15. Apakah mempunyai penyakit kulit? Jika "Ya" tuliskan! (contoh: panu, scabies (gudig) dll)', 'textarea', false, true, 15, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'tindakan_operasi', '16. Apakah pernah melakukan tindakan operasi? Jika "Ya" tuliskan! (kapan? dan operasi apa)', 'textarea', false, true, 16, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'penyakit_jantung', '17. Apakah mempunyai penyakit jantung? Jika "Ya" tuliskan!', 'textarea', false, true, 17, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'terapi', '18. Apakah ada terapi yang sedang dilakukan? Jika "Ya" tuliskan!', 'textarea', false, true, 18, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        $this->createFieldConfig($informasiKesehatanStep->id, 'bpjs_asuransi', '19. Apakah mempunyai BPJS / Asuransi kesehatan lainnya? Jika "Ya" tuliskan! (nomor BPJS/ Asuransi yang lain)', 'textarea', false, true, 19, [
            'max' => 500
        ], null, 'Jika tidak ada, kosongkan');

        // ========== UKURAN SERAGAM ==========
        $ukuranOptions = json_encode([
            ['value' => 'S', 'label' => 'S'],
            ['value' => 'M', 'label' => 'M'],
            ['value' => 'L', 'label' => 'L'],
            ['value' => 'XL', 'label' => 'XL'],
            ['value' => 'XXL', 'label' => 'XXL'],
            ['value' => 'custom', 'label' => 'Custom']
        ]);

        $this->createFieldConfig($ukuranSeragamStep->id, 'ukuran_baju', '1. Ukuran Baju', 'select', true, true, 1, [], $ukuranOptions, 'Pilih ukuran baju');

        $this->createFieldConfig($ukuranSeragamStep->id, 'panjang_baju', '2. Panjang Baju (cm)', 'number', true, true, 2, [
            'min' => 1,
            'max' => 200
        ], null, 'Panjang baju dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lebar_dada', '3. Lebar Dada (cm)', 'number', true, true, 3, [
            'min' => 1,
            'max' => 200
        ], null, 'Lebar dada dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'panjang_pundak', '4. Panjang Pundak (cm)', 'number', true, true, 4, [
            'min' => 1,
            'max' => 200
        ], null, 'Panjang pundak dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'panjang_lengan', '5. Panjang Lengan (cm)', 'number', true, true, 5, [
            'min' => 1,
            'max' => 200
        ], null, 'Panjang lengan dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lebar_lengan', '6. Lebar Lengan (cm)', 'number', true, true, 6, [
            'min' => 1,
            'max' => 200
        ], null, 'Lebar lengan dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lingkar_ketiak', '7. Lingkar Ketiak (cm)', 'number', true, true, 7, [
            'min' => 1,
            'max' => 200
        ], null, 'Lingkar ketiak dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'panjang_punggung', '8. Panjang Punggung (cm)', 'number', true, true, 8, [
            'min' => 1,
            'max' => 200
        ], null, 'Panjang punggung dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lingkar_leher', '9. Lingkar Leher (cm)', 'number', true, true, 9, [
            'min' => 1,
            'max' => 200
        ], null, 'Lingkar leher dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'ukuran_celana_rok', '10. Ukuran Celana/Rok', 'select', true, true, 10, [], $ukuranOptions, 'Pilih ukuran celana/rok');

        $this->createFieldConfig($ukuranSeragamStep->id, 'panjang_celana_rok', '11. Panjang Celana/Rok (cm)', 'number', true, true, 11, [
            'min' => 1,
            'max' => 200
        ], null, 'Panjang celana/rok dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lingkar_pinggang', '12. Lingkar Pinggang (cm)', 'number', true, true, 12, [
            'min' => 1,
            'max' => 200
        ], null, 'Lingkar pinggang dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lingkar_pinggul', '13. Lingkar Pinggul (cm)', 'number', true, true, 13, [
            'min' => 1,
            'max' => 200
        ], null, 'Lingkar pinggul dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lingkar_paha', '14. Lingkar Paha (cm)', 'number', true, true, 14, [
            'min' => 1,
            'max' => 200
        ], null, 'Lingkar paha dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'kris_celana', '15. Kris Celana (cm)', 'number', true, true, 15, [
            'min' => 1,
            'max' => 200
        ], null, 'Kris celana dalam cm');

        $this->createFieldConfig($ukuranSeragamStep->id, 'lingkar_kaki', '16. Lingkar Kaki (cm)', 'number', true, true, 16, [
            'min' => 1,
            'max' => 200
        ], null, 'Lingkar kaki dalam cm');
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
        ?string $tooltip = null,
        ?string $placeholder = null
    ): void {
        ProfileFieldConfig::updateOrCreate(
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
                'placeholder' => $placeholder,
            ]
        );
    }
}
