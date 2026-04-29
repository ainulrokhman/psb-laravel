<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAgeGroup extends Model
{
    use HasFactory;
    
    protected $guarded = ['id', 'created_at', 'updated_at'];
    
    protected $casts = [
        'reference_date' => 'date',
    ];
    
    /**
     * Get the user that owns this age group assignment
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the age group config that this assignment references
     */
    public function ageGroupConfig(): BelongsTo
    {
        return $this->belongsTo(AgeGroupConfig::class, 'age_group_config_id');
    }
}
