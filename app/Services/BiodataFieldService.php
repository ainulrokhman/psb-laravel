<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBiodataField;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BiodataFieldService
{
    /**
     * Get fields untuk user dengan caching
     */
    public function getFieldsForUser(int $userId): Collection
    {
        return Cache::remember(
            "biodata_fields_user_{$userId}",
            3600, // 1 hour
            function () use ($userId) {
                return UserBiodataField::where('user_id', $userId)
                    ->get()
                    ->keyBy('field_name');
            }
        );
    }

    /**
     * Get single field value dengan caching
     */
    public function getFieldValue(int $userId, string $fieldName): ?string
    {
        return Cache::remember(
            "biodata_field_{$userId}_{$fieldName}",
            3600, // 1 hour
            function () use ($userId, $fieldName) {
                return UserBiodataField::where('user_id', $userId)
                    ->where('field_name', $fieldName)
                    ->value('field_value');
            }
        );
    }

    /**
     * Save fields dengan batch operation (optimized)
     * Perbaikan: Cek apakah sudah dalam transaction untuk menghindari nested transaction
     */
    public function saveFields(int $userId, array $fields): void
    {
        // Cek apakah sudah dalam transaction
        $alreadyInTransaction = DB::transactionLevel() > 0;
        
        if (!$alreadyInTransaction) {
            DB::beginTransaction();
        }
        
        try {
            $data = [];
            foreach ($fields as $fieldName => $fieldValue) {
                // Serialize complex data
                if (is_array($fieldValue) || is_object($fieldValue)) {
                    $fieldValue = json_encode($fieldValue);
                } else {
                    $fieldValue = (string) $fieldValue;
                }

                $data[] = [
                    'user_id' => $userId,
                    'field_name' => $fieldName,
                    'field_value' => $fieldValue,
                    'field_type' => $this->detectFieldType($fieldValue),
                    'updated_at' => now(),
                    'created_at' => now(),
                ];
            }

            // Chunk processing untuk avoid memory issue
            $chunks = array_chunk($data, 100);
            foreach ($chunks as $chunk) {
                try {
                    UserBiodataField::upsert(
                        $chunk,
                        ['user_id', 'field_name'], // Unique keys
                        ['field_value', 'field_type', 'updated_at'] // Update columns
                    );
                } catch (\Illuminate\Database\QueryException $e) {
                    // Handle unique constraint violation
                    if ($e->getCode() == 23000) { // Duplicate entry
                        // Retry dengan updateOrCreate
                        foreach ($chunk as $item) {
                            UserBiodataField::updateOrCreate(
                                [
                                    'user_id' => $item['user_id'],
                                    'field_name' => $item['field_name']
                                ],
                                [
                                    'field_value' => $item['field_value'],
                                    'field_type' => $item['field_type'],
                                    'updated_at' => $item['updated_at']
                                ]
                            );
                        }
                    } else {
                        throw $e;
                    }
                }
            }

            // Invalidate cache
            Cache::forget("biodata_fields_user_{$userId}");
            Cache::forget("biodata_fields_{$userId}");
            foreach (array_keys($fields) as $fieldName) {
                Cache::forget("biodata_field_{$userId}_{$fieldName}");
            }

            if (!$alreadyInTransaction) {
                DB::commit();
            }
        } catch (\Exception $e) {
            if (!$alreadyInTransaction) {
                DB::rollBack();
            }
            Log::error("Save biodata fields failed: " . $e->getMessage(), [
                'user_id' => $userId,
                'fields' => array_keys($fields),
                'error' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Detect field type dari value
     */
    private function detectFieldType($value): string
    {
        // Handle empty value
        if (empty($value) && $value !== '0' && $value !== 0) {
            return 'text';
        }
        
        // Check if it's a JSON string
        if (is_string($value) && (str_starts_with($value, '[') || str_starts_with($value, '{'))) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                return 'json';
            }
        }
        
        // Check email
        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }
        
        // Check numeric (but not if it's a JSON string)
        if (is_numeric($value) && !is_string($value) || (is_string($value) && is_numeric($value) && !str_contains($value, 'e') && !str_contains($value, 'E'))) {
            return 'number';
        }
        
        // Check file path
        if (is_string($value) && (str_starts_with($value, 'biodata/') || str_contains($value, '/'))) {
            return 'file';
        }
        
        // Check if it's already array/object
        if (is_array($value) || is_object($value)) {
            return 'json';
        }
        
        return 'text';
    }

    /**
     * Map field name ke database column.
     * Single source of truth — digunakan dari BiodataController, BiodataReportController,
     * SantriController, ProgressHelper, dan SeleksiPointService.
     */
    public static function mapFieldToColumn(string $fieldName): string
    {
        $mapping = [
            'nik'                           => 'nik',
            'fullname'                      => 'full_name',
            'address'                       => 'tempat_tinggal',
            'gender'                        => 'jenis_kelamin',
            'birthday'                      => 'tanggal_lahir',
            'tempat_lahir'                  => 'tempat_lahir',
            'kewarganegaraan'               => 'kewarganegaraan',
            'anak_ke'                       => 'anak_ke',
            'saudara_kandung'               => 'saudara_kandung',
            'saudara_tiri'                  => 'saudara_tiri',
            'email'                         => 'email',
            'bb'                            => 'berat_badan',
            'tb'                            => 'tinggi_badan',
            'gol'                           => 'golongan_darah',
            'riwayat'                       => 'riwayat_penyakit',
            'nisn'                          => 'nisn',
            'sekolah'                       => 'asal_sekolah',
            'sekolah_manual'                => 'asal_sekolah',
            'npsn'                          => 'npsn',
            'kab_kota'                      => 'kab_kota',
            'rapor_bahasa_indonesia_sem1'   => 'rapor_bahasa_indonesia_sem1',
            'rapor_matematika_sem1'         => 'rapor_matematika_sem1',
            'rapor_ipa_sem1'                => 'rapor_ipa_sem1',
            'rapor_bahasa_indonesia_sem2'   => 'rapor_bahasa_indonesia_sem2',
            'rapor_matematika_sem2'         => 'rapor_matematika_sem2',
            'rapor_ipa_sem2'                => 'rapor_ipa_sem2',
            'saudara_1_nama'                => 'saudara_1_nama',
            'saudara_1_jenjang'             => 'saudara_1_jenjang',
            'saudara_1_sekolah'             => 'saudara_1_sekolah',
            'saudara_1_status'              => 'saudara_1_status',
            'saudara_2_nama'                => 'saudara_2_nama',
            'saudara_2_jenjang'             => 'saudara_2_jenjang',
            'saudara_2_sekolah'             => 'saudara_2_sekolah',
            'saudara_2_status'              => 'saudara_2_status',
            'saudara_3_nama'                => 'saudara_3_nama',
            'saudara_3_jenjang'             => 'saudara_3_jenjang',
            'saudara_3_sekolah'             => 'saudara_3_sekolah',
            'saudara_3_status'              => 'saudara_3_status',
            'saudara_4_nama'                => 'saudara_4_nama',
            'saudara_4_jenjang'             => 'saudara_4_jenjang',
            'saudara_4_sekolah'             => 'saudara_4_sekolah',
            'saudara_4_status'              => 'saudara_4_status',
            'saudara_5_nama'                => 'saudara_5_nama',
            'saudara_5_jenjang'             => 'saudara_5_jenjang',
            'saudara_5_sekolah'             => 'saudara_5_sekolah',
            'saudara_5_status'              => 'saudara_5_status',
        ];

        return $mapping[$fieldName] ?? $fieldName;
    }

    /**
     * Resolve nilai field biodata dari student (User model).
     * Pengganti resolveBiodataField() di SeleksiPointService.
     *
     * Urutan resolusi:
     * 1. mapFieldToColumn() — normalisasi alias (sekolah → asal_sekolah, dll)
     * 2. Kolom langsung di tabel users
     * 3. user_biodata_fields
     * 4. user_biodata_fields dengan prefix wali (ayah_, ibu_, wali_)
     */
    public static function resolveStudentFieldValue(User $student, string $refField): ?string
    {
        // 1. Normalisasi alias
        $resolvedField = self::mapFieldToColumn($refField);

        // 2. Kolom langsung di User model
        if (isset($student->$resolvedField) && $student->$resolvedField !== null && $student->$resolvedField !== '') {
            return (string) $student->$resolvedField;
        }

        // 3. user_biodata_fields langsung
        $value = $student->getBiodataField($resolvedField);
        if ($value !== null && $value !== '') {
            return $value;
        }

        // 4. Prefix wali (ayah_, ibu_, wali_)
        $waliPrefixes = ['ayah', 'ibu', 'wali'];

        // 4a. Prefix spesifik jika field berakhiran _ayah/_ibu/_wali
        foreach ($waliPrefixes as $waliType) {
            if (str_ends_with($resolvedField, '_' . $waliType)) {
                $value = $student->getBiodataField($waliType . '_' . $resolvedField);
                if ($value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        // 4b. Fallback semua prefix
        foreach ($waliPrefixes as $waliType) {
            $value = $student->getBiodataField($waliType . '_' . $resolvedField);
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
