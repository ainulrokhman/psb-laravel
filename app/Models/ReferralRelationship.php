<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralRelationship extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_id',
        'referred_id',
        'referral_code_used',
        'status',
        'reward_status',
        'metadata',
        'completed_at'
    ];

    protected $casts = [
        'metadata' => 'array',
        'completed_at' => 'datetime'
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Reward status constants
    const REWARD_STATUS_PENDING = 'pending';
    const REWARD_STATUS_GIVEN = 'given';
    const REWARD_STATUS_EXPIRED = 'expired';

    /**
     * Get the user who gave the referral.
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /**
     * Get the user who used the referral.
     */
    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_id');
    }

    /**
     * Get the rewards for this referral relationship.
     */
    public function rewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class, 'referral_relationship_id');
    }

    /**
     * Get the activities for this referral relationship.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ReferralActivity::class, 'referral_relationship_id');
    }

    /**
     * Scope a query to only include completed referrals.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope a query to only include pending referrals.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include referrals with given rewards.
     */
    public function scopeRewardGiven($query)
    {
        return $query->where('reward_status', self::REWARD_STATUS_GIVEN);
    }

    /**
     * Mark the referral as completed.
     */
    public function markAsCompleted(): bool
    {
        return $this->update([
            'status' => self::STATUS_COMPLETED,
            'completed_at' => now()
        ]);
    }

    /**
     * Mark the referral as cancelled.
     */
    public function markAsCancelled(): bool
    {
        return $this->update(['status' => self::STATUS_CANCELLED]);
    }

    /**
     * Mark reward as given.
     */
    public function markRewardAsGiven(): bool
    {
        return $this->update(['reward_status' => self::REWARD_STATUS_GIVEN]);
    }

    /**
     * Check if the referral is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if reward has been given.
     */
    public function isRewardGiven(): bool
    {
        return $this->reward_status === self::REWARD_STATUS_GIVEN;
    }
}
