<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAgeGroup;
use App\Models\Jenjang;
use App\Models\AgeGroupConfig;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AgeGroupingService
{
    /**
     * Calculate age group based on birth date and reference date
     * Menggunakan konfigurasi dari tabel age_group_configs
     *
     * @param string|Carbon $tanggalLahir
     * @param string|Carbon $referenceDate
     * @param int|null $jenjangId
     * @return string|null
     */
    public static function calculateAgeGroup($tanggalLahir, $referenceDate = '2026-04-01', $jenjangId = null): ?string
    {
        try {
            if (!$tanggalLahir || !$jenjangId) {
                return null;
            }

            $birthDate = Carbon::parse($tanggalLahir);
            $refDate = Carbon::parse($referenceDate);

            // Calculate age in months
            $ageInMonths = $birthDate->diffInMonths($refDate);

            // Get jenjang dengan configs (dengan caching untuk performa)
            $jenjang = Jenjang::with(['ageGroupConfigs' => function ($query) {
                $query->active()->orderBy('order');
            }])->find($jenjangId);

            if (!$jenjang || !$jenjang->age_grouping_active) {
                return null;
            }

            // Cari config yang sesuai dengan usia
            foreach ($jenjang->ageGroupConfigs as $config) {
                if ($config->matchesAge($ageInMonths)) {
                    return $config->group_name;
                }
            }

            return null; // Tidak masuk kategori manapun
        } catch (\Exception $e) {
            Log::error('Error calculating age group: ' . $e->getMessage(), [
                'tanggal_lahir' => $tanggalLahir,
                'reference_date' => $referenceDate,
                'jenjang_id' => $jenjangId
            ]);
            return null;
        }
    }

    /**
     * Calculate age group and return config object
     * Mengembalikan AgeGroupConfig object untuk mendapatkan ID
     *
     * @param string|Carbon $tanggalLahir
     * @param string|Carbon $referenceDate
     * @param int|null $jenjangId
     * @return AgeGroupConfig|null
     */
    public static function calculateAgeGroupConfig($tanggalLahir, $referenceDate = '2026-04-01', $jenjangId = null): ?AgeGroupConfig
    {
        try {
            if (!$tanggalLahir || !$jenjangId) {
                return null;
            }

            $birthDate = Carbon::parse($tanggalLahir);
            $refDate = Carbon::parse($referenceDate);

            // Calculate age in months
            $ageInMonths = $birthDate->diffInMonths($refDate);

            // Get jenjang dengan configs
            $jenjang = Jenjang::with(['ageGroupConfigs' => function ($query) {
                $query->active()->orderBy('order');
            }])->find($jenjangId);

            if (!$jenjang || !$jenjang->age_grouping_active) {
                return null;
            }

            // Cari config yang sesuai dengan usia
            foreach ($jenjang->ageGroupConfigs as $config) {
                if ($config->matchesAge($ageInMonths)) {
                    return $config;
                }
            }

            return null; // Tidak masuk kategori manapun
        } catch (\Exception $e) {
            Log::error('Error calculating age group: ' . $e->getMessage(), [
                'tanggal_lahir' => $tanggalLahir,
                'reference_date' => $referenceDate,
                'jenjang_id' => $jenjangId
            ]);
            return null;
        }
    }

    /**
     * Assign age group to user
     *
     * @param User $user
     * @return bool
     */
    public static function assignAgeGroup(User $user): bool
    {
        try {
            // Reload jenjang relationship
            if (!$user->relationLoaded('jenjang')) {
                $user->load('jenjang');
            }

            // Check if age grouping is active for this jenjang
            if (!$user->jenjang || !$user->jenjang->age_grouping_active) {
                return false;
            }

            if (!$user->tanggal_lahir) {
                // Hapus assignment jika tanggal lahir tidak ada
                $user->userAgeGroup?->delete();
                return false;
            }

            $referenceDate = $user->jenjang->age_grouping_reference_date ?? '2026-04-01';

            // Get age group config untuk mendapatkan ID
            $ageGroupConfig = self::calculateAgeGroupConfig(
                $user->tanggal_lahir,
                $referenceDate,
                $user->jenjang_id
            );

            $ageGroup = $ageGroupConfig ? $ageGroupConfig->group_name : null;

            // Update atau create user_age_groups
            UserAgeGroup::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'age_group' => $ageGroup, // Tetap simpan sebagai string untuk backward compatibility
                    'age_group_config_id' => $ageGroupConfig?->id, // Simpan foreign key untuk referential integrity
                    'reference_date' => $referenceDate,
                ]
            );

            return true;
        } catch (\Exception $e) {
            Log::error('Error assigning age group: ' . $e->getMessage(), [
                'user_id' => $user->id
            ]);
            return false;
        }
    }

    /**
     * Bulk assign age group for all users in a jenjang
     *
     * @param int $jenjangId
     * @return array
     */
    public static function bulkAssignAgeGroup(int $jenjangId): array
    {
        $jenjang = Jenjang::with(['ageGroupConfigs' => function ($query) {
            $query->active()->orderBy('order');
        }])->findOrFail($jenjangId);

        if (!$jenjang->age_grouping_active) {
            return [
                'success' => false,
                'message' => 'Pengelompokan usia tidak aktif untuk jenjang ini',
                'processed' => 0,
                'updated' => 0
            ];
        }

        // Check if config exists
        if ($jenjang->ageGroupConfigs->isEmpty()) {
            return [
                'success' => false,
                'message' => 'Konfigurasi kelompok usia belum dibuat untuk jenjang ini. Silakan buat konfigurasi terlebih dahulu.',
                'processed' => 0,
                'updated' => 0
            ];
        }

        $users = User::where('jenjang_id', $jenjangId)
            ->whereNotNull('tanggal_lahir')
            ->get();

        $processed = 0;
        $updated = 0;
        $referenceDate = $jenjang->age_grouping_reference_date ?? '2026-04-01';

        foreach ($users as $user) {
            $processed++;

            // Get age group config untuk mendapatkan ID
            $ageGroupConfig = self::calculateAgeGroupConfig(
                $user->tanggal_lahir,
                $referenceDate,
                $jenjangId
            );

            $ageGroup = $ageGroupConfig ? $ageGroupConfig->group_name : null;

            // Get current age group from pivot table
            $currentAgeGroup = $user->userAgeGroup?->age_group;

            if ($currentAgeGroup !== $ageGroup) {
                UserAgeGroup::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'age_group' => $ageGroup, // Tetap simpan sebagai string untuk backward compatibility
                        'age_group_config_id' => $ageGroupConfig?->id, // Simpan foreign key untuk referential integrity
                        'reference_date' => $referenceDate,
                    ]
                );
                $updated++;
            }
        }

        return [
            'success' => true,
            'message' => "Berhasil memproses {$processed} siswa, {$updated} data ter-update",
            'processed' => $processed,
            'updated' => $updated
        ];
    }
}
