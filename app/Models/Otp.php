<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Otp extends Model
{
    use HasFactory;

    // Standardized OTP types
    public const TYPE_REGISTRATION = 'registration';
    public const TYPE_LOGIN = 'login';
    public const TYPE_FORGOT_PIN = 'forgot_pin';
    public const TYPE_PASSWORD_RESET = 'password_reset';

    protected $fillable = [
        'phone',
        'otp_code',
        'type',
        'is_verified',
        'expires_at',
        'verified_at',
        'ip_address',
        'user_agent'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'is_verified' => 'boolean'
    ];

    /**
     * Check if OTP is expired
     * Adding a small 10-second grace period for server time drift
     */
    public function isExpired(): bool
    {
        return $this->expires_at->addSeconds(10)->isPast();
    }

    /**
     * Check if OTP is valid (not expired and not verified)
     */
    public function isValid(): bool
    {
        return !$this->isExpired() && !$this->is_verified;
    }

    /**
     * Mark OTP as verified
     */
    public function markAsVerified(): void
    {
        $this->update([
            'is_verified' => true,
            'verified_at' => now()
        ]);
    }

    /**
     * Generate a random 6-digit OTP code
     */
    public static function generateCode(): string
    {
        return str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new OTP for the given phone number
     */
    public static function createForPhone(string $phone, string $type = self::TYPE_REGISTRATION, int $expiryMinutes = 5): self
    {
        // Invalidate any existing unverified OTPs for this phone and type
        self::where('phone', $phone)
            ->where('type', $type)
            ->where('is_verified', false)
            ->delete();

        return self::create([
            'phone' => $phone,
            'otp_code' => self::generateCode(),
            'type' => $type,
            'expires_at' => now()->addMinutes($expiryMinutes),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Verify OTP code for phone number
     */
    public static function verify(string $phone, string $otpCode, string $type = self::TYPE_REGISTRATION): ?self
    {
        $otp = self::where('phone', $phone)
            ->where('otp_code', $otpCode)
            ->where('type', $type)
            ->where('is_verified', false)
            ->first();

        if (!$otp) {
            return null;
        }

        if ($otp->isExpired()) {
            return null;
        }

        $otp->markAsVerified();
        return $otp;
    }

    /**
     * Clean up expired OTPs
     */
    public static function cleanupExpired(): int
    {
        return self::where('expires_at', '<', now())->delete();
    }
}
