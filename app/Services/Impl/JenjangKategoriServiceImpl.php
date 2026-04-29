<?php

namespace App\Services\Impl;

use App\Models\JenjangKategori;
use App\Services\JenjangKategoriService;
use Illuminate\Support\Facades\DB;

class JenjangKategoriServiceImpl implements JenjangKategoriService
{
    public function save(array $data): JenjangKategori
    {
        return DB::transaction(function () use ($data) {
            $payload = [
                'kategori' => $data['kategori'],
                'is_active' => $data['is_active'] ?? 1,
            ];
            if (!empty($data['id'])) {
                JenjangKategori::where('id', $data['id'])->update($payload);
                return JenjangKategori::findOrFail($data['id']);
            }
            return JenjangKategori::create($payload);
        });
    }

    public function delete(int $id): void
    {
        JenjangKategori::destroy($id);
    }
}
