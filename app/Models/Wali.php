<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wali extends Model
{
    use HasFactory;
    public const TYPE_AYAH = 'ayah';
    public const TYPE_IBU = 'ibu';
    public const TYPE_WALI = 'wali';
    public const STATUS_ADA = 'Ada';
    public const STATUS_WAFAT = 'Wafat';
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted()
    {
        static::saved(fn () => event(new \App\Events\WaliSantriDataUpdated()));
        static::deleted(fn () => event(new \App\Events\WaliSantriDataUpdated()));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
