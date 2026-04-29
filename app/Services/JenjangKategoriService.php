<?php

namespace App\Services;

use App\Models\JenjangKategori;

interface JenjangKategoriService
{
    /**
     * Create or update a JenjangKategori.
     * @param array $data expects: kategori, optional id
     */
    public function save(array $data): JenjangKategori;

    public function delete(int $id): void;
}
