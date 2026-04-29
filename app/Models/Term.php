<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Term extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'rincian',
        'total',
        'outstanding_amount',
        'paid_amount',
    ];

    protected $casts = [
        'rincian'            => 'array',
        'total'              => 'decimal:2',
        'outstanding_amount' => 'integer',
        'paid_amount'        => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
