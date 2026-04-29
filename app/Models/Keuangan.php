<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Keuangan extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'spp_amount',
        'infaq_amount',
        'uang_pangkal_plan',
        'is_agreed',
        'signature_image',
        'status',
        'notes'
    ];

    protected $casts = [
        'is_agreed' => 'boolean',
        'spp_amount' => 'integer',
        'infaq_amount' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
