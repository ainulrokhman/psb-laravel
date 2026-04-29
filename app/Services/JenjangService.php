<?php

namespace App\Services;

use App\Models\Jenjang;

interface JenjangService
{
    /**
     * Create or update a Jenjang.
     * @param array $data expects: jenjang_kategori_id, jenjang, optional id
     */
    public function save(array $data): Jenjang;

    public function delete(int $id): void;
}
