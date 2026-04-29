<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk biodata_jenjang_steps
 * 
 * Relasi antara jenjang dan step (untuk step yang berbeda per jenjang)
 */
class BiodataJenjangStep extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Relasi ke jenjang
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    /**
     * Relasi ke step
     */
    public function step(): BelongsTo
    {
        return $this->belongsTo(BiodataStep::class);
    }

    /**
     * Scope untuk step yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk filter berdasarkan jenjang
     */
    public function scopeForJenjang($query, int $jenjangId)
    {
        return $query->where('jenjang_id', $jenjangId);
    }

    /**
     * Scope untuk order by step_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('step_order');
    }
}

