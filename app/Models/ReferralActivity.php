<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'activity_type',
        'referral_code',
        'referral_relationship_id',
        'metadata',
        'ip_address',
        'user_agent'
    ];

    protected $casts = [
        'metadata' => 'array'
    ];

    // Activity type constants
    const TYPE_CODE_GENERATED = 'code_generated';
    const TYPE_CODE_SHARED = 'code_shared';
    const TYPE_REFERRAL_USED = 'referral_used';
    const TYPE_REWARD_CLAIMED = 'reward_claimed';
    const TYPE_CODE_ACTIVATED = 'code_activated';
    const TYPE_CODE_DEACTIVATED = 'code_deactivated';

    /**
     * Get the user who performed the activity.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the referral relationship associated with this activity.
     */
    public function referralRelationship(): BelongsTo
    {
        return $this->belongsTo(ReferralRelationship::class, 'referral_relationship_id');
    }

    /**
     * Scope a query to only include activities by type.
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('activity_type', $type);
    }

    /**
     * Scope a query to only include activities for a specific referral code.
     */
    public function scopeForCode($query, string $code)
    {
        return $query->where('referral_code', $code);
    }

    /**
     * Scope a query to only include recent activities.
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Create a new activity record.
     */
    public static function log(
        int $userId,
        string $activityType,
        ?string $referralCode = null,
        ?int $referralRelationshipId = null,
        ?array $metadata = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'user_id' => $userId,
            'activity_type' => $activityType,
            'referral_code' => $referralCode,
            'referral_relationship_id' => $referralRelationshipId,
            'metadata' => $metadata,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent
        ]);
    }

    /**
     * Get human-readable activity description.
     */
    public function getDescriptionAttribute(): string
    {
        switch ($this->activity_type) {
            case self::TYPE_CODE_GENERATED:
                return 'Kode referal berhasil dibuat';
            case self::TYPE_CODE_SHARED:
                return 'Kode referal dibagikan';
            case self::TYPE_REFERRAL_USED:
                return 'Kode referal digunakan untuk registrasi';
            case self::TYPE_REWARD_CLAIMED:
                return 'Reward referal berhasil diklaim';
            case self::TYPE_CODE_ACTIVATED:
                return 'Kode referal diaktifkan';
            case self::TYPE_CODE_DEACTIVATED:
                return 'Kode referal dinonaktifkan';
            default:
                return 'Aktivitas referal';
        }
    }

    /**
     * Get activity icon.
     */
    public function getIconAttribute(): string
    {
        switch ($this->activity_type) {
            case self::TYPE_CODE_GENERATED:
                return '🎯';
            case self::TYPE_CODE_SHARED:
                return '📤';
            case self::TYPE_REFERRAL_USED:
                return '✅';
            case self::TYPE_REWARD_CLAIMED:
                return '🎁';
            case self::TYPE_CODE_ACTIVATED:
                return '🟢';
            case self::TYPE_CODE_DEACTIVATED:
                return '🔴';
            default:
                return '📝';
        }
    }
}
