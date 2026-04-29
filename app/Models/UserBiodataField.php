<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class UserBiodataField extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'field_name',
        'field_value',
        'field_type',
    ];

    /**
     * Relationship ke user
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Invalidate cache saat update/delete
     */
    protected static function booted()
    {
        static::saved(function ($field) {
            Cache::forget("biodata_field_{$field->user_id}_{$field->field_name}");
            Cache::forget("biodata_fields_user_{$field->user_id}");
            Cache::forget("biodata_fields_{$field->user_id}");
        });
        
        static::deleted(function ($field) {
            Cache::forget("biodata_field_{$field->user_id}_{$field->field_name}");
            Cache::forget("biodata_fields_user_{$field->user_id}");
            Cache::forget("biodata_fields_{$field->user_id}");
        });
    }
}
