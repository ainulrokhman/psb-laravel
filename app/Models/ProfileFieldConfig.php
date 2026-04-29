<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk profile_field_configs
 *
 * Konfigurasi field form profile per step dan jenjang
 */
class ProfileFieldConfig extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * Cast attributes
     */
    protected $casts = [
        'is_required' => 'boolean',
        'is_visible' => 'boolean',
        'validation_rules' => 'array',
        'options' => 'array',
    ];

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
        return $this->belongsTo(ProfileStep::class, 'step_id');
    }

    /**
     * Scope untuk field yang visible
     */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    /**
     * Scope untuk field yang required
     */
    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    /**
     * Scope untuk filter berdasarkan jenjang
     */
    public function scopeForJenjang($query, ?int $jenjangId)
    {
        if ($jenjangId === null) {
            return $query->whereNull('jenjang_id');
        }

        return $query->where(function ($q) use ($jenjangId) {
            $q->where('jenjang_id', $jenjangId)
                ->orWhereNull('jenjang_id');
        });
    }

    /**
     * Scope untuk order by field_order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('field_order');
    }
}
