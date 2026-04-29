<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Jenjang extends Model
{
    use HasFactory;
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'form_cost' => 'integer',
    ];

    /**
     * Get the effective form cost for this jenjang.
     * Falls back to the global setting if no jenjang-specific cost is set.
     */
    public function getEffectiveFormCostAttribute(): int
    {
        if (!is_null($this->form_cost)) {
            return $this->form_cost;
        }
        return (int) \App\Models\Settings::get('form_cost', 50000);
    }

    public function jenjangKategori(): BelongsTo
    {
        return $this->belongsTo(JenjangKategori::class, 'jenjang_kategori_id');
    }

    function bayaJenis(): HasMany
    {
        return $this->hasMany(BayaJenis::class, 'jenjang_id');
    }

    /**
     * Get the parent readiness template for this jenjang
     */
    public function parentReadinessTemplate(): HasOne
    {
        return $this->hasOne(ParentReadinessTemplate::class, 'jenjang_id');
    }

    /**
     * Scope a query to only include active jenjang.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get age group configurations for this jenjang
     */
    public function ageGroupConfigs(): HasMany
    {
        return $this->hasMany(AgeGroupConfig::class, 'jenjang_id')
            ->where('is_active', true)
            ->orderBy('order');
    }
}
