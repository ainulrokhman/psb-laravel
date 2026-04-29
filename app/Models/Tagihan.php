<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tagihan extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'amount'           => 'integer',
        'admin_fee'        => 'integer',
        'item_id'          => 'integer',
        'user_id'          => 'integer',
        'is_free'          => 'boolean',
        'settlement_time'  => 'datetime',
        'last_webhook_at'  => 'datetime',
        'webhook_data'     => 'array',
    ];

    /**
     * Get the user that owns the tagihan.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the baya item associated with the tagihan.
     */
    public function bayaItem()
    {
        return $this->belongsTo(BayaItem::class, 'item_id');
    }

    /**
     * Scope a query to only include pending tagihans.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include paid tagihans (paid and settlement).
     */
    public function scopePaid($query)
    {
        return $query->whereIn('status', ['paid', 'settlement']);
    }

    /**
     * Scope a query to only include settlement tagihans.
     */
    public function scopeSettlement($query)
    {
        return $query->where('status', 'settlement');
    }

    /**
     * Scope a query to only include failed tagihans.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Get formatted amount.
     */
    public function getFormattedAmountAttribute()
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    /**
     * Get total amount including admin fee.
     * Returns 0 for free tagihans.
     */
    public function getTotalAmountAttribute(): int
    {
        if ($this->is_free) return 0;
        return $this->amount + $this->admin_fee;
    }

    /**
     * Get formatted total amount.
     */
    public function getFormattedTotalAmountAttribute()
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }
}
