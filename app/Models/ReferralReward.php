<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'referral_relationship_id',
        'user_id',
        'reward_type',
        'reward_value',
        'status',
        'claimed_at',
        'expires_at',
        'metadata'
    ];

    protected $casts = [
        'reward_value' => 'decimal:2',
        'claimed_at' => 'datetime',
        'expires_at' => 'datetime',
        'metadata' => 'array'
    ];

    // Reward type constants
    const TYPE_POINTS = 'points';
    const TYPE_DISCOUNT = 'discount';
    const TYPE_CASHBACK = 'cashback';
    const TYPE_BONUS = 'bonus';

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_CLAIMED = 'claimed';
    const STATUS_EXPIRED = 'expired';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_REJECTED = 'rejected';

    /**
     * Get the user who receives the reward.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the referral relationship that generated this reward.
     */
    public function referralRelationship(): BelongsTo
    {
        return $this->belongsTo(ReferralRelationship::class, 'referral_relationship_id');
    }

    /**
     * Scope a query to only include claimed rewards.
     */
    public function scopeClaimed($query)
    {
        return $query->where('status', self::STATUS_CLAIMED);
    }

    /**
     * Scope a query to only include pending rewards.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include non-expired rewards.
     */
    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
                ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope a query to only include rewards by type.
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('reward_type', $type);
    }

    /**
     * Claim the reward.
     */
    public function claim(): bool
    {
        if ($this->isClaimable()) {
            return $this->update([
                'status' => self::STATUS_CLAIMED,
                'claimed_at' => now()
            ]);
        }

        return false;
    }

    /**
     * Check if the reward can be claimed.
     */
    public function isClaimable(): bool
    {
        return $this->status === self::STATUS_PENDING &&
            ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * Check if the reward is claimed.
     */
    public function isClaimed(): bool
    {
        return $this->status === self::STATUS_CLAIMED;
    }

    /**
     * Check if the reward is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Mark the reward as expired.
     */
    public function markAsExpired(): bool
    {
        return $this->update(['status' => self::STATUS_EXPIRED]);
    }

    /**
     * Get formatted reward value.
     */
    public function getFormattedValueAttribute(): string
    {
        switch ($this->reward_type) {
            case self::TYPE_POINTS:
                return number_format($this->reward_value) . ' poin';
            case self::TYPE_DISCOUNT:
                return $this->reward_value . '%';
            case self::TYPE_CASHBACK:
                return 'Rp ' . number_format($this->reward_value, 0, ',', '.');
            default:
                return $this->reward_value;
        }
    }
}
