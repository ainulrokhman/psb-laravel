<?php

namespace App\Services\Impl;

use App\Models\Wali;
use App\Services\WaliSantriApiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class WaliSantriApiServiceImpl implements WaliSantriApiService
{
    /**
     * Get all guardians merged by name/phone with their related students (santri).
     *
     * @return Collection
     */
    public function getMergedWaliWithSantri(): Collection
    {
        return Cache::remember('wali_santri_api_data', 3600, function () {
            // Start query from Users (Santri) to include all registered students
            $students = \App\Models\User::santri()
                ->select(['id', 'full_name', 'jenis_kelamin', 'jenjang_id', 'kategori_id', 'nisn', 'updated_at'])
                ->with([
                    'jenjang:id,jenjang',
                    'kategori:id,kategori',
                    'nomorPendaftaran:id,user_id,nomor',
                    'wali' => function ($query) {
                        $query->select([
                            'id', 'user_id', 'type', 'nama', 'no_hp', 'tempat_lahir', 
                            'tanggal_lahir', 'pekerjaan', 'instansi', 'pendidikan', 
                            'penghasilan', 'tempat_tinggal', 'updated_at'
                        ]);
                    }
                ])
                ->get();

            $families = collect();

            foreach ($students as $student) {
                $walis = $student->wali;
                
                $ayah = $walis->where('type', 'ayah')->first();
                $ibu = $walis->where('type', 'ibu')->first();
                $wali = $walis->where('type', 'wali')->first();

                // If parents exist, generate a family key to group siblings
                if ($ayah || $ibu || $wali) {
                    $familyKey = $this->generateFamilyKey($ayah, $ibu, $wali);
                } else {
                    // If no parents data yet, use student ID as a unique temporary family key
                    $familyKey = 'temp_s_' . $student->id;
                }

                if ($families->has($familyKey)) {
                    $family = $families->get($familyKey);
                    $family['children'][] = $this->formatStudent($student);
                    $families->put($familyKey, $family);
                } else {
                    $families->put($familyKey, [
                        'family_id' => md5($familyKey),
                        'is_temporary_family' => !($ayah || $ibu || $wali),
                        'ayah' => $ayah ? $this->formatWali($ayah) : null,
                        'ibu' => $ibu ? $this->formatWali($ibu) : null,
                        'wali' => $wali ? $this->formatWali($wali) : null,
                        'children' => [$this->formatStudent($student)],
                    ]);
                }
            }

            return $families->values()->map(function ($family) {
                $family['children'] = collect($family['children'])->unique('id')->values();
                $family['total_children'] = count($family['children']);
                return $family;
            });
        });
    }

    private function generateFamilyKey($ayah, $ibu, $wali): string
    {
        $keys = [];
        if ($ayah) $keys[] = 'a_' . strtolower(trim($ayah->nama)) . '_' . trim($ayah->no_hp);
        if ($ibu) $keys[] = 'i_' . strtolower(trim($ibu->nama)) . '_' . trim($ibu->no_hp);
        
        // If neither ayah nor ibu exists, use wali
        if (empty($keys) && $wali) {
            $keys[] = 'w_' . strtolower(trim($wali->nama)) . '_' . trim($wali->no_hp);
        }

        sort($keys);
        return implode('|', $keys);
    }

    private function formatWali($wali): array
    {
        // Infer gender from type
        $jenisKelamin = null;
        if ($wali->type === 'ayah') $jenisKelamin = 'Laki-laki';
        elseif ($wali->type === 'ibu') $jenisKelamin = 'Perempuan';

        return [
            'nama' => $wali->nama,
            'no_hp' => $wali->no_hp,
            'jenis_kelamin' => $jenisKelamin,
            'tempat_lahir' => $wali->tempat_lahir,
            'tanggal_lahir' => $wali->tanggal_lahir,
            'updated_at' => $wali->updated_at?->toIso8601String(),
        ];
    }

    private function formatStudent($student): array
    {
        return [
            'id' => $student->id,
            'nomor_pendaftaran' => $student->nomorPendaftaran?->nomor,
            'nisn' => $student->nisn,
            'nama' => $student->full_name,
            'tempat_lahir' => $student->tempat_lahir,
            'tanggal_lahir' => $student->tanggal_lahir,
            'jenis_kelamin' => $student->jenis_kelamin,
            'jenjang' => $student->jenjang?->jenjang,
            'kategori' => $student->kategori?->kategori,
            'updated_at' => $student->updated_at?->toIso8601String(),
        ];
    }
}
