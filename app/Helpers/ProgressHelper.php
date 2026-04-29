<?php

namespace App\Helpers;

use App\Services\BiodataService;
use App\Models\FormAnswer;
use App\Models\Keuangan;
use App\Models\ParentReadinessForm;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\BiodataConfigService;
use App\Services\BiodataFieldService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

class ProgressHelper
{
    /**
     * Get progress status for a user
     */
    public static function getProgressStatus(User $user): array
    {
        $progress = [
            'registration' => self::checkRegistration($user),
            'payment' => self::checkPayment($user),
            'biodata_anak' => self::checkBiodataAnak($user),
            'biodata_ortu' => self::checkBiodataOrtu($user),
            'form_keuangan' => self::checkFormKeuangan($user),
            'kesiapan' => self::checkKesiapan($user),
            'survey' => self::checkSurvey($user),
            'term' => self::checkTerm($user),
            // 'ujian_online' => self::checkUjianOnline($user),
        ];

        // Profile completion hanya dihitung jika profile aktif untuk jenjang
        if (!self::isProfileHidden($user)) {
            $progress['profile_completion'] = self::checkProfileCompletion($user);
        }

        return $progress;
    }

    /**
     * Check if user has completed registration
     */
    private static function checkRegistration(User $user): bool
    {
        return !empty($user->full_name) && !empty($user->phone);
    }

    /**
     * Check if user has completed payment
     */
    private static function checkPayment(User $user): bool
    {
        $tagihan = Tagihan::where([
            ['user_id', $user->id],
            ['item_type', 'formulir']
        ])->whereIn('status', ['paid', 'settlement'])->first();

        return $tagihan !== null;
    }

    /**
     * Check if user has paid (lunas) - public method for views
     */
    public static function isPaymentCompleted(User $user): bool
    {
        return self::checkPayment($user);
    }

    /**
     * Get payment status for display
     */
    public static function getPaymentStatus(User $user): string
    {
        $tagihan = Tagihan::where([
            ['user_id', $user->id],
            ['item_type', 'formulir']
        ])->where('status', '!=', 'cancel')->first();

        if (!$tagihan) {
            return 'Belum Ada Tagihan';
        }

        switch ($tagihan->status) {
            case 'paid':
                return 'Lunas (Paid)';
            case 'settlement':
                return 'Lunas (Settlement)';
            case 'pending':
                return 'Menunggu Pembayaran';
            case 'failed':
                return 'Pembayaran Gagal';
            case 'expired':
                return 'Pembayaran Kedaluwarsa';
            default:
                return ucfirst($tagihan->status);
        }
    }

    /**
     * Get payment status with styling class
     */
    public static function getPaymentStatusWithClass(User $user): array
    {
        $tagihan = Tagihan::where([
            ['user_id', $user->id],
            ['item_type', 'formulir']
        ])->where('status', '!=', 'cancel')->first();

        if (!$tagihan) {
            return [
                'status' => 'Belum Ada Tagihan',
                'class' => 'badge-secondary',
                'is_paid' => false
            ];
        }

        switch ($tagihan->status) {
            case 'paid':
                return [
                    'status' => 'Lunas (Paid)',
                    'class' => 'badge-success',
                    'is_paid' => true
                ];
            case 'settlement':
                return [
                    'status' => 'Lunas (Settlement)',
                    'class' => 'badge-success',
                    'is_paid' => true
                ];
            case 'pending':
                return [
                    'status' => 'Menunggu Pembayaran',
                    'class' => 'badge-warning',
                    'is_paid' => false
                ];
            case 'failed':
                return [
                    'status' => 'Pembayaran Gagal',
                    'class' => 'badge-danger',
                    'is_paid' => false
                ];
            case 'expired':
                return [
                    'status' => 'Pembayaran Kedaluwarsa',
                    'class' => 'badge-danger',
                    'is_paid' => false
                ];
            default:
                return [
                    'status' => ucfirst($tagihan->status),
                    'class' => 'badge-secondary',
                    'is_paid' => false
                ];
        }
    }

    /**
     * Check if user has completed profile completion
     * Based on required fields from ProfileConfigService
     */
    private static function checkProfileCompletion(User $user): bool
    {
        $jenjangId = $user->jenjang_id;
        if (!$jenjangId) {
            return false;
        }

        // Get ProfileConfigService instance
        $configService = app(\App\Services\ProfileConfigService::class);

        // Get all visible steps
        $steps = $configService->getVisibleStepsForJenjang($jenjangId);

        if ($steps->isEmpty()) {
            return false;
        }

        // Check each step
        foreach ($steps as $step) {
            $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
            $requiredFields = $fields->where('is_required', true)->pluck('field_name');

            if ($requiredFields->isEmpty()) {
                continue; // Skip if no required fields
            }

            // Check if all required fields are filled
            $completedFields = $user->profileFields()
                ->whereIn('field_name', $requiredFields)
                ->whereNotNull('field_value')
                ->where('field_value', '!=', '')
                ->pluck('field_name');

            if ($completedFields->count() !== $requiredFields->count()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if user has completed biodata anak
     * Based on required fields from BiodataConfigService
     */
    private static function checkBiodataAnak(User $user): bool
    {
        $jenjangId = $user->jenjang_id;
        if (!$jenjangId) {
            return false;
        }

        // Get BiodataConfigService instance
        $configService = app(BiodataConfigService::class);

        // Get all santri steps
        $santriSteps = $configService->getVisibleSteps($jenjangId, 'santri');

        if ($santriSteps->isEmpty()) {
            // Fallback to old check if no steps configured
            return !empty($user->nik) &&
                !empty($user->full_name) &&
                !empty($user->jenis_kelamin) &&
                !empty($user->tanggal_lahir) &&
                !empty($user->nisn) &&
                !empty($user->asal_sekolah);
        }

        // Eager load biodataFields to avoid N+1 query
        if (!$user->relationLoaded('biodataFields')) {
            $user->load('biodataFields');
        }

        // Get cached column list
        $usersColumns = self::getUsersTableColumns();

        // Check all required fields in all santri steps
        foreach ($santriSteps as $step) {
            $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
            $requiredFields = $fields->where('is_visible', true)->where('is_required', true);

            foreach ($requiredFields as $field) {
                $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);
                $hasValue = false;

                // Check if column exists in users table
                if (in_array($dbField, $usersColumns)) {
                    $userValue = $user->$dbField ?? null;
                    // Handle value 0 and false correctly (sinkron dengan getMissingBiodataAnakFields)
                    $hasValue = ($userValue !== null && $userValue !== '' && $userValue !== false) || $userValue === 0 || $userValue === '0';
                } else {
                    // Check in user_biodata_fields table (use cached relationship)
                    $biodataField = $user->biodataFields->where('field_name', $field->field_name)->first();
                    $biodataValue = $biodataField?->field_value;
                    // Handle value 0 and false correctly
                    $hasValue = ($biodataValue !== null && $biodataValue !== '' && $biodataValue !== false) || $biodataValue === 0 || $biodataValue === '0';
                }

                // If any required field is missing, biodata is not complete
                if (!$hasValue) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Map field name to database column
     */

    /**
     * Get users table columns (cached)
     */
    private static function getUsersTableColumns(): array
    {
        return Cache::remember('users_table_columns', 3600, function () {
            return Schema::getColumnListing('users');
        });
    }

    /**
     * Check if user has completed biodata orang tua
     * Based on required fields from BiodataConfigService
     */
    private static function checkBiodataOrtu(User $user): bool
    {
        $jenjangId = $user->jenjang_id;
        if (!$jenjangId) {
            return false;
        }

        // Get BiodataConfigService instance
        $configService = app(BiodataConfigService::class);

        // Get all wali steps
        $waliSteps = $configService->getVisibleSteps($jenjangId, 'wali');

        if ($waliSteps->isEmpty()) {
            // Fallback to old check if no steps configured
            $walis = $user->wali;
            if (!$walis || $walis->isEmpty()) return false;

            // Check if at least one wali (ayah OR ibu OR wali) data is complete
            foreach ($walis as $wali) {
                $waliComplete = !empty($wali->nama) &&
                    !empty($wali->pekerjaan) &&
                    !empty($wali->tempat_lahir) &&
                    !empty($wali->tanggal_lahir) &&
                    !empty($wali->tempat_tinggal) &&
                    !empty($wali->penghasilan);

                if ($waliComplete) {
                    return true;
                }
            }

            return false;
        }

        // Eager load wali to avoid N+1 query
        if (!$user->relationLoaded('wali')) {
            $user->load('wali');
        }

        // Map step slug to wali type
        $stepToWaliType = [
            'wali1' => 'ayah',
            'wali2' => 'ibu',
            'wali3' => 'wali'
        ];

        // Check all required fields in all wali steps
        foreach ($waliSteps as $step) {
            $waliType = $stepToWaliType[$step->step_slug] ?? null;
            if (!$waliType) {
                continue;
            }

            // Get wali record for this type (from eager loaded relationship)
            $wali = $user->wali->where('type', $waliType)->first();
            if (!$wali) {
                // If wali step is required but wali record doesn't exist, check if step is required
                $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
                $requiredFields = $fields->where('is_visible', true)->where('is_required', true);

                // If there are required fields but no wali record, biodata is not complete
                if ($requiredFields->isNotEmpty()) {
                    return false;
                }
                continue;
            }

            // Get fields for this step
            $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
            $requiredFields = $fields->where('is_visible', true)->where('is_required', true);

            // Eager load biodataFields to avoid N+1 query
            if (!$user->relationLoaded('biodataFields')) {
                $user->load('biodataFields');
            }

            // Check all required fields
            foreach ($requiredFields as $field) {
                $fieldName = $field->field_name;
                $hasValue = false;

                // Map field name to wali column
                $waliFieldMap = [
                    'nama' => 'nama',
                    'pekerjaan' => 'pekerjaan',
                    'tempat_lahir' => 'tempat_lahir',
                    'tanggal_lahir' => 'tanggal_lahir',
                    'tempat_tinggal' => 'tempat_tinggal',
                    'penghasilan' => 'penghasilan',
                    'jabatan' => 'jabatan',
                    'pendidikan' => 'pendidikan',
                    'no_hp' => 'no_hp',
                ];

                $waliColumn = $waliFieldMap[$fieldName] ?? $fieldName;

                // Check if field exists in wali table (static)
                if (isset($wali->$waliColumn)) {
                    $waliValue = $wali->$waliColumn;
                    // Handle value 0 and false correctly
                    $hasValue = ($waliValue !== null && $waliValue !== '' && $waliValue !== false) || $waliValue === 0 || $waliValue === '0';
                }

                // If not found in wali table, check in user_biodata_fields (for dynamic fields like nik)
                // Perbaikan: sinkronkan dengan getMissingBiodataOrtuFields()
                if (!$hasValue) {
                    $prefix = $waliType . '_';
                    $biodataFieldName = $prefix . $fieldName;
                    $biodataFieldValue = $user->getBiodataField($biodataFieldName);
                    // Handle value 0 and false correctly
                    $hasValue = ($biodataFieldValue !== null && $biodataFieldValue !== '' && $biodataFieldValue !== false) || $biodataFieldValue === 0 || $biodataFieldValue === '0';
                }

                // If any required field is missing, biodata is not complete
                if (!$hasValue) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Check if user has completed form keuangan
     */
    private static function checkFormKeuangan(User $user): bool
    {
        $keuangan = Keuangan::where('user_id', $user->id)
            ->where('status', 'submitted')
            ->first();

        return $keuangan !== null;
    }

    /**
     * Check if user has completed kesiapan form
     */
    private static function checkKesiapan(User $user): bool
    {
        $formQuestions = \App\Models\FormQuestion::where('slug', 'kesiapan')->pluck('id');
        $answers = FormAnswer::where('user_id', $user->id)
            ->whereIn('form_question_id', $formQuestions)
            ->count();

        return $answers > 0;
    }

    /**
     * Check if user has completed parent readiness form (kept for backward compatibility)
     */
    private static function checkParentReadiness(User $user): bool
    {
        $form = ParentReadinessForm::where('user_id', $user->id)
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->first();

        // Form is considered complete if it exists and has been submitted
        // Verification (approval) is not required to proceed to survey
        return $form && (($form->status === ParentReadinessForm::STATUS_SUBMITTED) || ($form->status === ParentReadinessForm::STATUS_APPROVED));
    }

    /**
     * Check if user has completed parent readiness form verification (optional)
     */
    public static function checkParentReadinessVerification(User $user): bool
    {
        $form = ParentReadinessForm::where('user_id', $user->id)
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->first();

        // Verification is considered complete if form is approved
        return $form && $form->status === ParentReadinessForm::STATUS_APPROVED;
    }

    /**
     * Check if user has completed survey
     */
    private static function checkSurvey(User $user): bool
    {
        $formQuestions = \App\Models\FormQuestion::where('slug', 'survey')->pluck('id');
        $answers = FormAnswer::where('user_id', $user->id)
            ->whereIn('form_question_id', $formQuestions)
            ->count();

        return $answers > 0;
    }

    private static function checkTerm(User $user): bool
    {
        // Cari record term daftar ulang
        $term = \App\Models\Term::where('user_id', $user->id)->first();
        
        if (!$term) {
            return false;
        }

        // Cek apakah minimal 1 tagihan term terbayar/lunas
        $hasPaidTerm = Tagihan::where([
            ['user_id', $user->id],
            ['item_type', 'term']
        ])->whereIn('status', ['paid', 'settlement'])->exists();

        // Cek apakah ada invoice term yang sedang jalan ditagih (menunggu bayaran)
        $hasPendingBill = Tagihan::where([
            ['user_id', $user->id],
            ['item_type', 'term']
        ])->where('status', 'pending')->exists();

        // Daftar Ulang dianggap selesai sempurna (100%) apabila:
        // 1. outstanding_amount bernilai 0 (tidak ada item cicilan tersisa di rincian)
        // 2. TIDAK ADA Tagihan yang statusnya masih pending.
        // 3. User sudah mempunyai setidaknya riwayat bayar (lunas), ATAU Tagihan Total = 0 (keringanan penuh)
        if ($term->outstanding_amount == 0 && !$hasPendingBill) {
            if ($hasPaidTerm || $term->total == 0) {
                return true;
            }
        }

        return false;
    }


    /**
     * Check if user has completed ujian online
     */
    private static function checkUjianOnline(User $user): bool
    {
        // This would depend on your exam system
        // For now, return false as placeholder
        return false;
    }

    /**
     * Check if DU (Daftar Ulang) should be hidden for user's jenjang
     */
    private static function isDUHidden(User $user): bool
    {
        if (!$user->jenjang) {
            return false;
        }

        return (bool) !$user->jenjang->du_active;
    }

    /**
     * Check if Profile Completion should be hidden for user's jenjang
     */
    private static function isProfileHidden(User $user): bool
    {
        if (!$user->jenjang) {
            return false;
        }

        return (bool) !$user->jenjang->profile_active;
    }

    /**
     * Get available steps for user (excluding term if DU is active, excluding profile_completion if profile is inactive)
     */
    private static function getAvailableSteps(User $user): array
    {
        $steps = [
            'registration',
            'payment',
            'biodata_anak',
            'biodata_ortu',
            'form_keuangan',
            'kesiapan',
            'survey',
            'term',
            'profile_completion',
            // 'ujian_online'
        ];

        // Hide term step if DU is inactive for user's jenjang
        if (self::isDUHidden($user)) {
            $steps = array_filter($steps, function ($step) {
                return $step !== 'term';
            });
            $steps = array_values($steps); // Re-index array
        }

        // Hide profile_completion step if profile is inactive for user's jenjang
        if (self::isProfileHidden($user)) {
            $steps = array_filter($steps, function ($step) {
                return $step !== 'profile_completion';
            });
            $steps = array_values($steps); // Re-index array
        }

        return $steps;
    }

    /**
     * Get current step number (1-8)
     */
    public static function getCurrentStep(User $user): int
    {
        $progress = self::getProgressStatus($user);
        $steps = self::getAvailableSteps($user);

        foreach ($steps as $index => $step) {
            if (!($progress[$step] ?? false)) {
                return $index + 1;
            }
        }

        return count($steps); // All steps completed
    }

    /**
     * Get progress percentage (0-100)
     */
    public static function getProgressPercentage(User $user): int
    {
        $progress = self::getProgressStatus($user);
        $steps = self::getAvailableSteps($user);

        $completed = 0;
        $total = count($steps);

        foreach ($steps as $step) {
            if ($progress[$step] ?? false) {
                $completed++;
            }
        }

        if ($total == 0) {
            return 100;
        }

        return round(($completed / $total) * 100);
    }

    /**
     * Check if a specific step is accessible based on previous steps
     */
    public static function isStepAccessible(User $user, string $step): bool
    {
        // If term step and DU is hidden, it's not accessible
        if ($step === 'term' && self::isDUHidden($user)) {
            return false;
        }

        // Profile completion hanya accessible jika profile aktif untuk jenjang
        if ($step === 'profile_completion' && self::isProfileHidden($user)) {
            return false;
        }

        $steps = self::getAvailableSteps($user);
        $stepOrder = [];

        foreach ($steps as $index => $stepName) {
            $stepOrder[$stepName] = $index + 1;
        }

        $currentStep = self::getCurrentStep($user);
        $requiredStep = $stepOrder[$step] ?? 999;

        return $currentStep >= $requiredStep;
    }

    /**
     * Get the next step that user should complete
     */
    public static function getNextStep(User $user): ?string
    {
        $progress = self::getProgressStatus($user);
        $steps = self::getAvailableSteps($user);

        foreach ($steps as $step) {
            if (!($progress[$step] ?? false)) {
                return $step;
            }
        }

        return null; // All steps completed
    }

    /**
     * Get step information including name and description
     */
    public static function getStepInfo(string $step): array
    {
        $stepInfo = [
            'registration' => [
                'name' => 'Pendaftaran',
                'description' => 'Lengkapi data pendaftaran awal',
                'icon' => 'ki-user',
                'url' => route('santri.profile')
            ],
            'payment' => [
                'name' => 'Pembayaran',
                'description' => 'Lakukan pembayaran formulir pendaftaran',
                'icon' => 'ki-credit-cart',
                'url' => route('santri.profile')
            ],
            'biodata_anak' => [
                'name' => 'Biodata Anak',
                'description' => 'Lengkapi data diri peserta didik',
                'icon' => 'ki-notepad-edit',
                'url' => route('santri.biodata.index')
            ],
            'biodata_ortu' => [
                'name' => 'Biodata Orang Tua',
                'description' => 'Lengkapi data orang tua/wali',
                'icon' => 'ki-notepad-edit',
                'url' => route('santri.biodata.index') . '#wali1'
            ],
            'form_keuangan' => [
                'name' => 'Form Keuangan',
                'description' => 'Isi form informasi keuangan keluarga',
                'icon' => 'ki-bill',
                'url' => route('santri.keuangan.index')
            ],
            'kesiapan' => [
                'name' => 'Form Kesiapan Orang Tua',
                'description' => 'Download, isi, dan upload form kesiapan orang tua',
                'icon' => 'ki-questionnaire-tablet',
                'url' => route('santri.forms.kesiapan')
            ],
            'survey' => [
                'name' => 'Survey',
                'description' => 'Isi survey kepuasan dan feedback',
                'icon' => 'ki-chart-simple',
                'url' => route('santri.forms.survey')
            ],
            'term' => [
                'name' => 'Daftar Ulang',
                'description' => 'Lakukan pembayaran daftar ulang dan lengkapi persyaratan',
                'icon' => 'ki-credit-cart',
                'url' => route('santri.term.index')
            ],
            'profile_completion' => [
                'name' => 'Lengkapi Profile',
                'description' => 'Lengkapi data profile lengkap peserta',
                'icon' => 'ki-user-tick',
                'url' => route('profile.complete')
            ],
            'ujian_online' => [
                'name' => 'Ujian Online',
                'description' => 'Ikuti ujian online sesuai jadwal',
                'icon' => 'ki-teacher',
                'url' => route('santri.tryout.index')
            ]
        ];

        return $stepInfo[$step] ?? [
            'name' => 'Step Tidak Diketahui',
            'description' => 'Step tidak valid',
            'icon' => 'ki-question',
            'url' => route('santri.profile')
        ];
    }

    /**
     * Get step name in Indonesian
     */
    public static function getStepName(string $step): string
    {
        $stepInfo = self::getStepInfo($step);
        return $stepInfo['name'];
    }

    /**
     * Get current step information
     */
    public static function getCurrentStepInfo(User $user): array
    {
        $currentStep = self::getCurrentStep($user);
        $steps = self::getAvailableSteps($user);

        if ($currentStep <= count($steps)) {
            $currentStepName = $steps[$currentStep - 1];
            return self::getStepInfo($currentStepName);
        }

        return [
            'name' => 'Semua Step Selesai',
            'description' => 'Selamat! Anda telah menyelesaikan semua tahapan pendaftaran',
            'icon' => 'ki-check-circle',
            'url' => route('santri.profile')
        ];
    }

    /**
     * Get next step information
     */
    public static function getNextStepInfo(User $user): ?array
    {
        $nextStep = self::getNextStep($user);
        if ($nextStep) {
            return self::getStepInfo($nextStep);
        }
        return null;
    }

    /**
     * Check if user is on the correct step (not ahead or behind)
     */
    public static function isOnCorrectStep(User $user, string $step): bool
    {
        // If term step and DU is hidden, user is never on this step
        if ($step === 'term' && self::isDUHidden($user)) {
            return false;
        }

        // Profile completion hanya accessible jika profile aktif untuk jenjang
        if ($step === 'profile_completion' && self::isProfileHidden($user)) {
            return false;
        }

        $currentStep = self::getCurrentStep($user);
        $steps = self::getAvailableSteps($user);
        $stepOrder = [];

        foreach ($steps as $index => $stepName) {
            $stepOrder[$stepName] = $index + 1;
        }

        $requiredStep = $stepOrder[$step] ?? 999;
        return $currentStep === $requiredStep;
    }

    /**
     * Get all steps with their completion status and information
     */
    public static function getAllStepsInfo(User $user): array
    {
        $progress = self::getProgressStatus($user);
        $steps = self::getAvailableSteps($user);

        $allStepsInfo = [];
        foreach ($steps as $index => $step) {
            $stepInfo = self::getStepInfo($step);
            $allStepsInfo[] = [
                'step' => $step,
                'step_number' => $index + 1,
                'name' => $stepInfo['name'],
                'description' => $stepInfo['description'],
                'icon' => $stepInfo['icon'],
                'url' => $stepInfo['url'],
                'completed' => $progress[$step] ?? false,
                'is_current' => self::isOnCorrectStep($user, $step),
                'is_accessible' => self::isStepAccessible($user, $step)
            ];
        }

        return $allStepsInfo;
    }

    /**
     * Get missing required fields for biodata anak
     * 
     * @param User $user
     * @return array Array of missing fields with step and field info
     */
    public static function getMissingBiodataAnakFields(User $user): array
    {
        $jenjangId = $user->jenjang_id;
        if (!$jenjangId) {
            return [];
        }

        // Get BiodataConfigService instance
        $configService = app(BiodataConfigService::class);

        // Get all santri steps
        $santriSteps = $configService->getVisibleSteps($jenjangId, 'santri');

        if ($santriSteps->isEmpty()) {
            return [];
        }

        // Eager load biodataFields to avoid N+1 query
        if (!$user->relationLoaded('biodataFields')) {
            $user->load('biodataFields');
        }

        // Get cached column list
        $usersColumns = self::getUsersTableColumns();

        $missingFields = [];

        // Check all required fields in all santri steps
        foreach ($santriSteps as $step) {
            $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
            $requiredFields = $fields->where('is_visible', true)->where('is_required', true);

            foreach ($requiredFields as $field) {
                $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);
                $hasValue = false;

                // Check if column exists in users table
                if (in_array($dbField, $usersColumns)) {
                    $userValue = $user->$dbField ?? null;
                    // Handle value 0 and false correctly (sinkron dengan checkBiodataAnak)
                    $hasValue = ($userValue !== null && $userValue !== '' && $userValue !== false) || $userValue === 0 || $userValue === '0';
                } else {
                    // Check in user_biodata_fields table (use cached relationship)
                    $biodataField = $user->biodataFields->where('field_name', $field->field_name)->first();
                    $biodataValue = $biodataField?->field_value;
                    // Handle value 0 and false correctly
                    $hasValue = ($biodataValue !== null && $biodataValue !== '' && $biodataValue !== false) || $biodataValue === 0 || $biodataValue === '0';
                }

                // If field is missing, add to missing fields list
                if (!$hasValue) {
                    $missingFields[] = [
                        'step_slug' => $step->step_slug,
                        'step_name' => $step->step_name,
                        'field_name' => $field->field_name,
                        'field_label' => $field->field_label,
                        'field_type' => $field->field_type,
                        'step_order' => $step->step_order ?? 0,
                    ];
                }
            }
        }

        // Sort by step_order
        usort($missingFields, function ($a, $b) {
            return $a['step_order'] <=> $b['step_order'];
        });

        return $missingFields;
    }

    /**
     * Get missing required fields for biodata orang tua
     * 
     * @param User $user
     * @return array Array of missing fields with step and field info
     */
    public static function getMissingBiodataOrtuFields(User $user): array
    {
        $jenjangId = $user->jenjang_id;
        if (!$jenjangId) {
            return [];
        }

        // Get BiodataConfigService instance
        $configService = app(BiodataConfigService::class);

        // Get all wali steps
        $waliSteps = $configService->getVisibleSteps($jenjangId, 'wali');

        if ($waliSteps->isEmpty()) {
            return [];
        }

        // Eager load wali to avoid N+1 query
        if (!$user->relationLoaded('wali')) {
            $user->load('wali');
        }

        // Map step slug to wali type
        $stepToWaliType = [
            'wali1' => 'ayah',
            'wali2' => 'ibu',
            'wali3' => 'wali'
        ];

        $missingFields = [];

        // Check all required fields in all wali steps
        foreach ($waliSteps as $step) {
            $waliType = $stepToWaliType[$step->step_slug] ?? null;
            if (!$waliType) {
                continue;
            }

            // Get wali record for this type (from eager loaded relationship)
            $wali = $user->wali->where('type', $waliType)->first();

            // Get fields for this step
            $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
            $requiredFields = $fields->where('is_visible', true)->where('is_required', true);

            // If wali record doesn't exist and there are required fields, add all as missing
            if (!$wali && $requiredFields->isNotEmpty()) {
                foreach ($requiredFields as $field) {
                    $missingFields[] = [
                        'step_slug' => $step->step_slug,
                        'step_name' => $step->step_name,
                        'wali_type' => $waliType,
                        'field_name' => $field->field_name,
                        'field_label' => $field->field_label,
                        'field_type' => $field->field_type,
                        'step_order' => $step->step_order ?? 0,
                    ];
                }
                continue;
            }

            if (!$wali) {
                continue;
            }

            // Check all required fields
            foreach ($requiredFields as $field) {
                $fieldName = $field->field_name;
                $hasValue = false;

                // Map field name to wali column
                $waliFieldMap = [
                    'nama' => 'nama',
                    'pekerjaan' => 'pekerjaan',
                    'tempat_lahir' => 'tempat_lahir',
                    'tanggal_lahir' => 'tanggal_lahir',
                    'tempat_tinggal' => 'tempat_tinggal',
                    'penghasilan' => 'penghasilan',
                    'jabatan' => 'jabatan',
                    'pendidikan' => 'pendidikan',
                    'no_hp' => 'no_hp',
                ];

                $waliColumn = $waliFieldMap[$fieldName] ?? $fieldName;

                // Check if field exists in wali table
                if (isset($wali->$waliColumn)) {
                    $waliValue = $wali->$waliColumn;
                    // Handle value 0 and false correctly
                    $hasValue = ($waliValue !== null && $waliValue !== '' && $waliValue !== false) || $waliValue === 0 || $waliValue === '0';
                } else {
                    $hasValue = false;
                }

                // If not found in wali table, check in user_biodata_fields (for dynamic fields like nik)
                if (!$hasValue) {
                    $prefix = $waliType . '_';
                    $biodataFieldName = $prefix . $fieldName;
                    $biodataFieldValue = $user->getBiodataField($biodataFieldName);
                    // Handle value 0 and false correctly
                    $hasValue = ($biodataFieldValue !== null && $biodataFieldValue !== '' && $biodataFieldValue !== false) || $biodataFieldValue === 0 || $biodataFieldValue === '0';
                }

                // If field is missing, add to missing fields list
                if (!$hasValue) {
                    $missingFields[] = [
                        'step_slug' => $step->step_slug,
                        'step_name' => $step->step_name,
                        'wali_type' => $waliType,
                        'field_name' => $fieldName,
                        'field_label' => $field->field_label,
                        'field_type' => $field->field_type,
                        'step_order' => $step->step_order ?? 0,
                    ];
                }
            }
        }

        // Sort by step_order
        usort($missingFields, function ($a, $b) {
            return $a['step_order'] <=> $b['step_order'];
        });

        return $missingFields;
    }
}
