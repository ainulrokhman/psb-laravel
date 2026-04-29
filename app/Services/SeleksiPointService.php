<?php

namespace App\Services;

use App\Models\User;
use App\Models\Jenjang;
use App\Models\Keuangan;
use App\Models\SeleksiPointCategory;
use App\Models\SeleksiPointRule;
use App\Models\StudentSeleksiPoint;
use App\Models\SeleksiPointSetting;
use App\Services\BiodataFieldService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SeleksiPointService
{
    public function evaluateAutoPointsForStudent(User $student, $jenjang)
    {
        $jenjangId = $jenjang instanceof Jenjang ? $jenjang->id : $jenjang;

        // Cek apakah setting on/off aktif untuk jenjang ini
        $setting = SeleksiPointSetting::where('jenjang_id', $jenjangId)->first();
        if (!$setting || !$setting->is_active) {
            return; // Fitur dimatikan
        }

        // Ambil semua category point untuk jenjang ini yang bersifat auto
        $categories = SeleksiPointCategory::with('rules')
            ->where('jenjang_id', $jenjangId)
            ->whereIn('calculation_type', ['auto_age', 'auto_biodata_field', 'auto_profile_field', 'auto_keuangan_field'])
            ->get();

        // Ambil kategori yang sudah di-override manual agar tidak ditimpa
        $overriddenCategoryIds = StudentSeleksiPoint::where('student_id', $student->id)
            ->where('is_manual_override', true)
            ->pluck('category_id')
            ->all();

        // Hitung semua hasil sekaligus, kumpulkan sebagai batch
        $rows = $categories
            ->reject(fn($category) => in_array($category->id, $overriddenCategoryIds))
            ->map(fn($category) => [
                'category' => $category,
                'result'   => $this->calculatePointForCategory($student, $category, [], [], [], $setting),
            ])
            ->filter(fn($item) => $item['result'] !== null)
            ->map(fn($item) => [
                'student_id'       => $student->id,
                'category_id'      => $item['category']->id,
                'point'            => $item['result']['point'],
                'description'      => $item['result']['description'],
                'is_manual_override' => false,
            ])
            ->values()
            ->all();

        // Hapus auto points lama yang bukan manual override agar data stale terhapus
        $autoCategoryIds = $categories->pluck('id')->all();
        if (!empty($autoCategoryIds)) {
            StudentSeleksiPoint::where('student_id', $student->id)
                ->whereIn('category_id', $autoCategoryIds)
                ->where('is_manual_override', false)
                ->delete();
        }

        // Batch upsert — satu query ke DB untuk semua kategori
        if (!empty($rows)) {
            StudentSeleksiPoint::upsert(
                $rows,
                ['student_id', 'category_id'],         // unique key
                ['point', 'description', 'is_manual_override']  // kolom yang di-update
            );
        }
    }

    /**
     * Re-evaluasi poin otomatis untuk SEMUA santri di sebuah jenjang.
     * Dipanggil setelah admin mengubah rules/categories agar poin langsung terupdate.
     *
     * OPTIMASI: bulk pre-load semua relasi per chunk → hanya 3 query DB tambahan
     * per chunk (biodata, profile, keuangan), tidak ada N+1 di dalam loop student.
     *
     * @param int $jenjangId
     * @return void
     */
    public function evaluateAutoPointsForJenjang(int $jenjangId): void
    {
        $setting = SeleksiPointSetting::where('jenjang_id', $jenjangId)->first();
        if (!$setting || !$setting->is_active) {
            return;
        }

        // Ambil semua category + rules sekali — dipakai ulang untuk setiap student
        $categories = SeleksiPointCategory::with('rules')
            ->where('jenjang_id', $jenjangId)
            ->whereIn('calculation_type', ['auto_age', 'auto_biodata_field', 'auto_profile_field', 'auto_keuangan_field'])
            ->get();

        if ($categories->isEmpty()) {
            return;
        }

        // Tentukan tipe apa saja yang BENAR-BENAR dipakai agar pre-load hanya query yang perlu
        $needsBiodata  = $categories->contains('calculation_type', 'auto_biodata_field');
        $needsProfile  = $categories->contains('calculation_type', 'auto_profile_field');
        $needsKeuangan = $categories->contains('calculation_type', 'auto_keuangan_field');

        $autoCategoryIds = $categories->pluck('id')->all();

        User::whereHas('role', fn($q) => $q->where('name', 'Santri'))
            ->where('jenjang_id', $jenjangId)
            ->chunk(100, function ($students) use ($categories, $needsBiodata, $needsProfile, $needsKeuangan, $setting, $autoCategoryIds) {

                $studentIds = $students->pluck('id')->all();

                // ── Delete auto points lama untuk student ini agar hasil yang tidak match rule terhapus ──
                if (!empty($autoCategoryIds)) {
                    StudentSeleksiPoint::whereIn('student_id', $studentIds)
                        ->whereIn('category_id', $autoCategoryIds)
                        ->where('is_manual_override', false)
                        ->delete();
                }

                // ── Bulk pre-load: 1 query per tipe yang dibutuhkan ──────────
                // Biodata: [ user_id => [ field_name => field_value ] ]
                $biodataMap = [];
                if ($needsBiodata) {
                    $rows = \DB::table('user_biodata_fields')
                        ->whereIn('user_id', $studentIds)
                        ->select('user_id', 'field_name', 'field_value')
                        ->get();
                    foreach ($rows as $row) {
                        $biodataMap[$row->user_id][$row->field_name] = $row->field_value;
                    }
                }

                // Profile: [ user_id => [ field_name => field_value ] ]
                $profileMap = [];
                if ($needsProfile) {
                    $rows = \DB::table('user_profile_fields')
                        ->whereIn('user_id', $studentIds)
                        ->select('user_id', 'field_name', 'field_value')
                        ->get();
                    foreach ($rows as $row) {
                        $profileMap[$row->user_id][$row->field_name] = $row->field_value;
                    }
                }

                // Keuangan: [ user_id => Keuangan ]
                $keuanganMap = [];
                if ($needsKeuangan) {
                    $keuangans = Keuangan::whereIn('user_id', $studentIds)->get()->keyBy('user_id');
                    $keuanganMap = $keuangans->all();
                }

                // ── Ambil semua override manual dalam chunk ini (satu query) ──
                $overriddenPairs = StudentSeleksiPoint::whereIn('student_id', $studentIds)
                    ->where('is_manual_override', true)
                    ->select('student_id', 'category_id')
                    ->get()
                    ->groupBy('student_id')
                    ->map(fn($rows) => $rows->pluck('category_id')->all())
                    ->all();

                // ── Hitung semua baris untuk seluruh student dalam chunk ──────
                $upsertRows = $students
                    ->flatMap(function ($student) use ($categories, $biodataMap, $profileMap, $keuanganMap, $overriddenPairs, $setting) {
                        $overriddenCatIds = $overriddenPairs[$student->id] ?? [];
                        return $categories
                            ->reject(fn($category) => in_array($category->id, $overriddenCatIds))
                            ->map(fn($category) => [
                                'category' => $category,
                                'result'   => $this->calculatePointForCategory(
                                    $student, $category, $biodataMap, $profileMap, $keuanganMap, $setting
                                ),
                                'student'  => $student,
                            ])
                            ->filter(fn($item) => $item['result'] !== null)
                            ->map(fn($item) => [
                                'student_id'         => $item['student']->id,
                                'category_id'        => $item['category']->id,
                                'point'              => $item['result']['point'],
                                'description'        => $item['result']['description'],
                                'is_manual_override' => false,
                            ]);
                    })
                    ->values()
                    ->all();

                // Satu upsert untuk seluruh chunk
                if (!empty($upsertRows)) {
                    try {
                        StudentSeleksiPoint::upsert(
                            $upsertRows,
                            ['student_id', 'category_id'],
                            ['point', 'description', 'is_manual_override']
                        );
                    } catch (\Throwable $e) {
                        Log::warning('evaluateAutoPointsForJenjang: upsert gagal — ' . $e->getMessage());
                    }
                }
            });
    }

    /**
     * Menghitung poin spesifik satu kategori untuk kandidat.
     * Menerima lookup maps yang sudah di-pre-load agar tidak ada query DB di sini.
     */
    private function calculatePointForCategory(
        User $student,
        SeleksiPointCategory $category,
        array $biodataMap = [],
        array $profileMap = [],
        array $keuanganMap = [],
        ?SeleksiPointSetting $setting = null
    ): ?array {
        switch ($category->calculation_type) {
            case 'auto_age':
                return $this->evaluateAutoAge($student, $category, $setting);

            case 'auto_biodata_field':
            case 'auto_profile_field':
                return $this->evaluateAutoUserField($student, $category, $biodataMap, $profileMap);

            case 'auto_keuangan_field':
                return $this->evaluateAutoKeuanganField($student, $category, $keuanganMap);

            default:
                return null;
        }
    }

    /**
     * Evaluasi poin umur
     *
     * PENTING: Pastikan age_reference_date selalu diset di tabel seleksi_point_settings
     * untuk konsistensi hasil. Jika tidak diset, kalkulasi menggunakan Carbon::now()
     * yang bisa berbeda antara Hitung Ulang bulk (queue) dan reset override (sync).
     */
    private function evaluateAutoAge(User $student, SeleksiPointCategory $category, ?SeleksiPointSetting $setting = null): ?array
    {
        // 1. Dapatkan tanggal lahir student
        $tanggalLahir = $this->getStudentDateOfBirth($student);
        if (!$tanggalLahir) return null;

        try {
            $tgLahir = Carbon::parse($tanggalLahir);
        } catch (\Exception $e) {
            Log::warning("SeleksiPointService: Invalid date format for student {$student->id} - {$tanggalLahir}");
            return null;
        }

        // 2. Tentukan tanggal acuan: gunakan setting per jenjang jika diset, fallback ke hari ini
        if (!$setting) {
            $setting = SeleksiPointSetting::where('jenjang_id', $category->jenjang_id)->first();
        }

        $cutOffDate = ($setting && $setting->age_reference_date)
            ? Carbon::parse($setting->age_reference_date)
            : Carbon::now();

        // Log untuk membantu debug perbedaan hasil antar environment
        Log::debug("SeleksiPointService@evaluateAutoAge", [
            'student_id'          => $student->id,
            'tanggal_lahir'       => $tanggalLahir,
            'cutoff_date'         => $cutOffDate->toDateString(),
            'age_reference_date'  => $setting?->age_reference_date ?? '(tidak diset — pakai hari ini)',
            'jenjang_id'          => $category->jenjang_id,
        ]);

        $umurTahun        = $tgLahir->diffInYears($cutOffDate);
        $sisaBulan        = $tgLahir->diffInMonths($cutOffDate) % 12;

        // PADDING bulan agar 5 tahun 1 bulan dikalkulasi sebagai 5.01, 10 bulan sebagai 5.10 (5.1 float)
        $umurBulanDesimal = (float) ($umurTahun . '.' . str_pad($sisaBulan, 2, '0', STR_PAD_LEFT));

        $point = $this->matchRulesValue($category->rules, $umurBulanDesimal);
        if ($point !== null) {
            $desc = $umurTahun . ' tahun';
            if ($sisaBulan > 0) {
                $desc .= ' ' . $sisaBulan . ' bulan';
            }
            // Tampilkan tanggal acuan jika bukan hari ini
            if ($setting && $setting->age_reference_date) {
                $desc .= ' (per ' . Carbon::parse($setting->age_reference_date)->format('d/m/Y') . ')';
            }
            return ['point' => $point, 'description' => $desc];
        }

        return null;
    }

    /**
     * Evaluasi poin berdasarkan field biodata / profil.
     * Menggunakan lookup maps pre-loaded agar tidak ada query DB per student.
     */
    private function evaluateAutoUserField(
        User $student,
        SeleksiPointCategory $category,
        array $biodataMap = [],
        array $profileMap = []
    ): ?array {
        if (empty($category->reference_field)) {
            return null;
        }

        // Mendukung multiple reference fields yang dipisah koma. e.g "ijazah_saudara_1, ijazah_saudara_2"
        $referenceFields = array_map('trim', explode(',', $category->reference_field));

        $totalPoint   = 0;
        $descriptions = [];
        $hasMatch     = false;

        foreach ($referenceFields as $refField) {
            $value = null;

            if ($category->calculation_type === 'auto_biodata_field') {
                // Cek lookup map dulu (bulk pre-load path)
                if (!empty($biodataMap)) {
                    $value = $biodataMap[$student->id][$refField] ?? null;
                    // Fallback ke BiodataFieldService jika field ada di tabel users langsung
                    if ($value === null) {
                        $value = BiodataFieldService::resolveStudentFieldValue($student, $refField);
                    }
                } else {
                    // Path lama (dipanggil dari evaluateAutoPointsForStudent)
                    $value = $this->resolveBiodataField($student, $refField);
                }
            } elseif ($category->calculation_type === 'auto_profile_field') {
                if (!empty($profileMap)) {
                    $value = $profileMap[$student->id][$refField] ?? null;
                } else {
                    $value = $student->getProfileField($refField);
                }
            }

            if ($value === null) continue;

            $point = $this->matchRulesValue($category->rules, $value);
            if ($point !== null) {
                $totalPoint   += $point;
                $descriptions[] = $this->sanitizeDescription($value);
                $hasMatch       = true;
            }
        }

        if ($hasMatch) {
            return [
                'point'       => $totalPoint,
                'description' => implode(', ', array_unique($descriptions)) ?: 'Ada Data',
            ];
        }

        return null;
    }

    /**
     * Evaluasi poin berdasarkan field dari tabel keuangas.
     * Menggunakan keuanganMap pre-loaded agar tidak ada query DB per student.
     */
    private function evaluateAutoKeuanganField(
        User $student,
        SeleksiPointCategory $category,
        array $keuanganMap = []
    ): ?array {
        if (empty($category->reference_field)) {
            return null;
        }

        // Gunakan lookup map jika tersedia, fallback ke query langsung
        $keuangan = $keuanganMap[$student->id]
            ?? Keuangan::where('user_id', $student->id)->first();

        if (!$keuangan) {
            return null;
        }

        $refField = trim($category->reference_field);

        // Pastikan field yang diminta ada di model Keuangan
        if (!array_key_exists($refField, $keuangan->getAttributes())) {
            Log::warning("SeleksiPointService: field '{$refField}' tidak ditemukan di tabel keuangas untuk student {$student->id}");
            return null;
        }

        $value = $keuangan->{$refField};

        if ($value === null || $value === '') {
            return null;
        }

        $point = $this->matchRulesValue($category->rules, $value);

        if ($point !== null) {
            return [
                'point'       => $point,
                'description' => $this->sanitizeDescription((string) $value),
            ];
        }

        return null;
    }

    /**
     * Resolve nilai field biodata, termasuk field wali yang disimpan dengan prefix.
     *
     * Beberapa field disimpan di kolom langsung di tabel `users` (bukan user_biodata_fields),
     * misalnya `sekolah` / `sekolah_manual` yang disimpan sebagai `asal_sekolah`.
     *
     * Strategy resolusi (berurutan):
     * 0. Alias mapping  — normalisasi nama field form → nama kolom DB yang sebenarnya
     * 1. Kolom langsung di User model (untuk field yang ada di tabel users)
     * 2. user_biodata_fields — coba langsung, lalu dengan prefix ayah_/ibu_/wali_
     */
    private function resolveBiodataField(User $student, string $refField): ?string
    {
        return BiodataFieldService::resolveStudentFieldValue($student, $refField);
    }

    /**
     * Mencocokkan nilai dengan rules yang ada
     */
    private function matchRulesValue($rules, $valueToTest): ?int
    {
        $defaultPoint = 0;
        $hasDefault = false;

        foreach ($rules as $rule) {
            if ($rule->is_default_else) {
                $defaultPoint = $rule->point;
                $hasDefault = true;
                continue;
            }

            $matched = false;
            switch ($rule->operator) {
                case '>=':
                    $matched = is_numeric($valueToTest) && is_numeric($rule->value_1)
                        ? (float) $valueToTest >= (float) $rule->value_1
                        : $valueToTest >= $rule->value_1;
                    break;
                case '<=':
                    $matched = is_numeric($valueToTest) && is_numeric($rule->value_1)
                        ? (float) $valueToTest <= (float) $rule->value_1
                        : $valueToTest <= $rule->value_1;
                    break;
                case '>':
                    $matched = is_numeric($valueToTest) && is_numeric($rule->value_1)
                        ? (float) $valueToTest > (float) $rule->value_1
                        : $valueToTest > $rule->value_1;
                    break;
                case '<':
                    $matched = is_numeric($valueToTest) && is_numeric($rule->value_1)
                        ? (float) $valueToTest < (float) $rule->value_1
                        : $valueToTest < $rule->value_1;
                    break;
                case '=':
                case '==':
                    $matched = strtolower(trim((string) $valueToTest)) == strtolower(trim((string) $rule->value_1));
                    break;
                case '!=':
                    $matched = strtolower(trim((string) $valueToTest)) != strtolower(trim((string) $rule->value_1));
                    break;
                case 'between':
                    if (is_numeric($valueToTest) && is_numeric($rule->value_1) && is_numeric($rule->value_2)) {
                        $matched = (float) $valueToTest >= (float) $rule->value_1
                                && (float) $valueToTest <= (float) $rule->value_2;
                    } else {
                        $matched = $valueToTest >= $rule->value_1 && $valueToTest <= $rule->value_2;
                    }
                    break;
                case 'boolean_true':
                    // Match: field tidak kosong / file sudah diupload
                    $matched = !empty(trim((string) $valueToTest));
                    break;
                case 'boolean_false':
                    // Match: field kosong / file belum diupload
                    $matched = empty(trim((string) $valueToTest));
                    break;
                case 'contains':
                    // Match: nilai mengandung substring (case-insensitive)
                    $matched = $rule->value_1 !== null
                        && str_contains(strtolower((string) $valueToTest), strtolower((string) $rule->value_1));
                    break;
                case 'in':
                    // Match: nilai termasuk dalam daftar (dipisah koma), misal "SMA, SMK, MA"
                    if ($rule->value_1 !== null) {
                        $list = array_map(fn($v) => strtolower(trim($v)), explode(',', (string) $rule->value_1));
                        $matched = in_array(strtolower(trim((string) $valueToTest)), $list, true);
                    }
                    break;
            }

            if ($matched) {
                return $rule->point;
            }
        }

        return $hasDefault ? $defaultPoint : null;
    }

    /**
     * Bersihkan deskripsi sebelum disimpan:
     * - Jika nilai adalah JSON array berisi file path → extract semua path, gabung dengan ', '
     * - Jika nilai adalah single file path (biodata/...) → kembalikan as-is
     * - Jika nilai biasa (teks, angka) → kembalikan as-is
     */
    private function sanitizeDescription(string $value): string
    {
        $trimmed = trim($value);

        // Coba parse sebagai JSON array
        $decoded = json_decode($trimmed, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            // Filter hanya yang berupa string path
            $paths = array_filter($decoded, fn($v) => is_string($v));
            if (!empty($paths)) {
                // Kembalikan path-path digabung, frontend akan render sebagai link
                return implode(', ', array_values($paths));
            }
        }

        return $trimmed;
    }

    /**
     * Helper get birthdate from student
     */
    private function getStudentDateOfBirth(User $student)
    {
        $isValidDate = fn($v) => !empty($v)
            && $v !== '0000-00-00'
            && !str_starts_with((string) $v, '0000');

        // Cek property langsung pada model User
        if ($isValidDate($student->tanggal_lahir)) {
            return $student->tanggal_lahir;
        }
        if ($isValidDate($student->tanggal_lahir_anak ?? null)) {
            return $student->tanggal_lahir_anak;
        }

        // Jika tidak ada di properties langsung, coba cari di relasi biodata dinamis
        if (method_exists($student, 'getBiodataField')) {
            $tanggalLahir = $student->getBiodataField('tanggal_lahir');
            if ($isValidDate($tanggalLahir)) return $tanggalLahir;
            $tanggalLahir = $student->getBiodataField('tanggal_lahir_anak');
            if ($isValidDate($tanggalLahir)) return $tanggalLahir;
        }

        return null;
    }
}
