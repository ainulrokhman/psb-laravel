<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgeGroupConfig extends Model
{
    use HasFactory;
    
    protected $guarded = ['id', 'created_at', 'updated_at'];
    
    protected $casts = [
        'is_active' => 'boolean',
        'min_age_months' => 'integer',
        'max_age_months' => 'integer',
        'order' => 'integer',
    ];
    
    /**
     * Get the jenjang that owns this config
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }
    
    /**
     * Scope a query to only include active configs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
    
    /**
     * Check if age in months falls within this group's range
     */
    public function matchesAge(int $ageInMonths): bool
    {
        return $ageInMonths >= $this->min_age_months && $ageInMonths <= $this->max_age_months;
    }

    /**
     * Get all user age group assignments that use this config
     */
    public function userAgeGroups(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserAgeGroup::class, 'age_group_config_id');
    }
}
