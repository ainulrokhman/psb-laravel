<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk biodata_steps
 * 
 * Menyimpan master step form biodata (santri1, santri2, wali1, dll)
 */
class BiodataStep extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Relasi ke field configs
     */
    public function fieldConfigs(): HasMany
    {
        return $this->hasMany(BiodataFieldConfig::class);
    }

    /**
     * Relasi ke jenjang steps
     */
    public function jenjangSteps(): HasMany
    {
        return $this->hasMany(BiodataJenjangStep::class);
    }

    /**
     * Scope untuk step yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk step default
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Scope untuk filter berdasarkan kategori
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('step_category', $category);
    }

    /**
     * Scope untuk order by step_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('step_order');
    }
}

