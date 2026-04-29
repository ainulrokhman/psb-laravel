<?php

namespace App\Services;

use Illuminate\Support\Collection;

interface WaliSantriApiService
{
    /**
     * Get all guardians merged by name/phone with their related students (santri).
     *
     * @return Collection
     */
    public function getMergedWaliWithSantri(): Collection;
}
