<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\HasApiTokens;
use App\Models\StudentSeleksiPoint;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'full_name',
    //     'phone',
    //     'pin',
    // ];
    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted()
    {
        static::saved(fn () => event(new \App\Events\WaliSantriDataUpdated()));
        static::deleted(fn () => event(new \App\Events\WaliSantriDataUpdated()));
    }


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at'    => 'datetime',
        'password'             => 'hashed',
        'custom_form_cost'     => 'integer',
        'is_free_registration' => 'boolean',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function wali(): HasMany
    {
        return $this->hasMany(Wali::class);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    /**
     * Relasi ke jenjang yang di-assign (untuk admin jenjang)
     */
    public function assignedJenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class, 'assigned_jenjang_id');
    }

    public function formAnswer(): HasMany
    {
        return $this->hasMany(FormAnswer::class);
    }

    public function tagihans(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function nomorPendaftaran(): HasOne
    {
        return $this->hasOne(NomorPendaftaran::class);
    }

    public function keuangan(): HasMany
    {
        return $this->hasMany(Keuangan::class);
    }

    public function terms(): HasOne
    {
        return $this->hasOne(Term::class);
    }

    // Referral relationships
    public function referralCodes(): HasMany
    {
        return $this->hasMany(UserReferralCode::class);
    }

    public function referralsGiven(): HasMany
    {
        return $this->hasMany(ReferralRelationship::class, 'referrer_id');
    }

    public function referralsReceived(): HasMany
    {
        return $this->hasMany(ReferralRelationship::class, 'referred_id');
    }

    /**
     * Scope for santri users
     */
    public function scopeSantri($query)
    {
        return $query->whereHas('role', function ($q) {
            $q->where('name', Role::SANTRI);
        });
    }

    /**
     * Scope for users with phone numbers
     */
    public function scopeWithPhone($query)
    {
        return $query->whereNotNull('phone')
            ->where('phone', '!=', '');
    }

    public function referralRewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class);
    }

    public function referralActivities(): HasMany
    {
        return $this->hasMany(ReferralActivity::class);
    }

    /**
     * Relationship ke biodata fields
     */
    public function biodataFields(): HasMany
    {
        return $this->hasMany(UserBiodataField::class);
    }

    /**
     * Get biodata field value (with caching)
     */
    public function getBiodataField(string $fieldName): ?string
    {
        return Cache::remember(
            "biodata_field_{$this->id}_{$fieldName}",
            3600, // 1 hour
            function () use ($fieldName) {
                return $this->biodataFields()
                    ->where('field_name', $fieldName)
                    ->value('field_value');
            }
        );
    }

    /**
     * Get all biodata fields as array (with caching)
     */
    public function getBiodataFieldsArray(): array
    {
        return Cache::remember(
            "biodata_fields_{$this->id}",
            3600, // 1 hour
            function () {
                return $this->biodataFields()
                    ->pluck('field_value', 'field_name')
                    ->toArray();
            }
        );
    }

    /**
     * Relationship ke profile fields
     */
    public function profileFields(): HasMany
    {
        return $this->hasMany(UserProfileField::class);
    }

    /**
     * Get profile field value (with caching)
     */
    public function getProfileField(string $fieldName): ?string
    {
        return Cache::remember(
            "profile_field_{$this->id}_{$fieldName}",
            3600, // 1 hour
            function () use ($fieldName) {
                return $this->profileFields()
                    ->where('field_name', $fieldName)
                    ->value('field_value');
            }
        );
    }

    /**
     * Get all profile fields as array (with caching)
     */
    public function getProfileFieldsArray(): array
    {
        return Cache::remember(
            "profile_fields_{$this->id}",
            3600, // 1 hour
            function () {
                return $this->profileFields()
                    ->pluck('field_value', 'field_name')
                    ->toArray();
            }
        );
    }

    /**
     * Get the active referral code for this user.
     */
    public function getActiveReferralCode(): ?string
    {
        $code = $this->referralCodes()
            ->active()
            ->notExpired()
            ->first();

        return $code ? $code->referral_code : null;
    }

    /**
     * Generate a new referral code for this user.
     */
    public function generateReferralCode(): string
    {
        do {
            $code = 'REF' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (UserReferralCode::where('referral_code', $code)->exists());

        $this->referralCodes()->create([
            'referral_code' => $code,
            'is_active' => true
        ]);

        // Log activity
        ReferralActivity::log(
            $this->id,
            ReferralActivity::TYPE_CODE_GENERATED,
            $code,
            null,
            ['auto_generated' => true]
        );

        return $code;
    }

    /**
     * Get referral statistics for this user.
     */
    public function getReferralStats(): array
    {
        return [
            'total_referrals' => $this->referralsGiven()->count(),
            'successful_referrals' => $this->referralsGiven()->completed()->count(),
            'pending_referrals' => $this->referralsGiven()->pending()->count(),
            'total_rewards' => $this->referralRewards()->claimed()->sum('reward_value'),
            'pending_rewards' => $this->referralRewards()->pending()->sum('reward_value'),
            'active_code' => $this->getActiveReferralCode()
        ];
    }

    /**
     * Get the display name for this user.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->name ?: 'User #' . $this->id;
    }

    /**
     * Check apakah user adalah admin jenjang
     */
    public function isAdminJenjang(): bool
    {
        return $this->assigned_jenjang_id !== null;
    }

    /**
     * Check apakah user bisa akses jenjang tertentu
     */
    public function canAccessJenjang(?int $jenjangId): bool
    {
        // Super admin (tidak punya assigned_jenjang_id) bisa akses semua
        if (!$this->assigned_jenjang_id) {
            return true;
        }

        // Admin jenjang hanya bisa akses jenjang mereka
        return $this->assigned_jenjang_id === $jenjangId;
    }

    /**
     * Get nama jenjang yang di-assign
     */
    public function getAssignedJenjangName(): ?string
    {
        if (!$this->assigned_jenjang_id) {
            return null;
        }

        if (!$this->relationLoaded('assignedJenjang')) {
            $this->load('assignedJenjang');
        }

        return $this->assignedJenjang?->jenjang;
    }

    /**
     * Get the age group assignment for this user
     */
    public function userAgeGroup(): HasOne
    {
        return $this->hasOne(UserAgeGroup::class);
    }

    /**
     * Relasi ke poin seleksi siswa
     */
    public function seleksiPoints(): HasMany
    {
        return $this->hasMany(StudentSeleksiPoint::class, 'student_id');
    }

    /**
     * Get age group name for this user (accessor)
     */
    public function getAgeGroupAttribute(): ?string
    {
        return $this->userAgeGroup?->age_group;
    }
}
