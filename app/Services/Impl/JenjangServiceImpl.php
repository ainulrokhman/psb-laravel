<?php

namespace App\Services\Impl;

use App\Models\Jenjang;
use App\Services\JenjangService;
use Illuminate\Support\Facades\DB;

class JenjangServiceImpl implements JenjangService
{
    public function save(array $data): Jenjang
    {
        return DB::transaction(function () use ($data) {
            $payload = [
                'jenjang_kategori_id'          => $data['jenjang_kategori_id'],
                'kode'                         => $data['kode'] ?? null,
                'jenjang'                      => $data['jenjang'],
                'form_cost'                    => $data['form_cost'] ?? null,
                'is_active'                    => $data['is_active'] ?? 1,
                'titip_akte'                   => $data['titip_akte'] ?? 0,
                'du_active'                    => $data['du_active'] ?? 0,
                'profile_active'               => $data['profile_active'] ?? 0,
                'parent_readiness_form_active'  => $data['parent_readiness_form_active'] ?? 1,
                'age_grouping_active'           => $data['age_grouping_active'] ?? 0,
                'age_grouping_reference_date'   => $data['age_grouping_reference_date'] ?? null,
            ];
            if (!empty($data['id'])) {
                Jenjang::where('id', $data['id'])->update($payload);
                return Jenjang::findOrFail($data['id']);
            }
            return Jenjang::create($payload);
        });
    }

    public function delete(int $id): void
    {
        Jenjang::destroy($id);
    }
}
