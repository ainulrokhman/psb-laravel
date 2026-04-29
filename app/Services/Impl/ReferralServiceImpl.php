<?php

namespace App\Services\Impl;

use App\Services\ReferralService;
use App\Models\User;
use App\Models\UserReferralCode;
use App\Models\ReferralRelationship;
use App\Models\ReferralReward;
use App\Models\ReferralActivity;
use App\Models\Tagihan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReferralServiceImpl implements ReferralService
{
    /**
     * Generate a referral code for a user.
     */
    public function generateReferralCode(int $userId): string
    {
        $user = User::findOrFail($userId);

        // Check if user already has an active code
        $existingCode = $user->getActiveReferralCode();
        if ($existingCode) {
            return $existingCode;
        }

        // Generate new code
        do {
            $code = 'REF' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (UserReferralCode::where('referral_code', $code)->exists());

        $user->referralCodes()->create([
            'referral_code' => $code,
            'is_active' => true
        ]);

        // Log activity
        ReferralActivity::log(
            $userId,
            ReferralActivity::TYPE_CODE_GENERATED,
            $code,
            null,
            ['auto_generated' => true]
        );

        return $code;
    }

    /**
     * Validate a referral code.
     */
    public function validateReferralCode(string $code): ?User
    {
        // Normalize code to uppercase for case-insensitive search
        $normalizedCode = strtoupper(trim($code));

        $referralCode = UserReferralCode::where('referral_code', $normalizedCode)
            ->active()
            ->notExpired()
            ->with('user')
            ->first();

        return $referralCode ? $referralCode->user : null;
    }

    /**
     * Process a referral during user registration.
     */
    public function processReferral(int $referredUserId, string $referralCode): ?ReferralRelationship
    {
        // Normalize referral code to uppercase
        $referralCode = strtoupper(trim($referralCode));

        $referrer = $this->validateReferralCode($referralCode);

        if (!$referrer) {
            throw new \Exception('Kode referral tidak valid atau sudah tidak aktif');
        }

        // Check if user is trying to refer themselves
        if ($referrer->id === $referredUserId) {
            throw new \Exception('Tidak dapat menggunakan kode referal sendiri');
        }

        // Check if referral already exists
        $existingReferral = ReferralRelationship::where('referrer_id', $referrer->id)
            ->where('referred_id', $referredUserId)
            ->first();

        if ($existingReferral) {
            throw new \Exception('Referal sudah pernah digunakan');
        }

        return DB::transaction(function () use ($referrer, $referredUserId, $referralCode) {
            // Create referral relationship (reward 100k created when referred pays formulir)
            $referral = ReferralRelationship::create([
                'referrer_id' => $referrer->id,
                'referred_id' => $referredUserId,
                'referral_code_used' => $referralCode,
                'status' => ReferralRelationship::STATUS_PENDING,
                'completed_at' => null
            ]);

            // Log activity
            ReferralActivity::log(
                $referrer->id,
                ReferralActivity::TYPE_REFERRAL_USED,
                $referralCode,
                $referral->id,
                ['referred_user_id' => $referredUserId]
            );

            return $referral;
        });
    }

    /**
     * Get referral statistics for a user.
     */
    public function getReferralStats(int $userId): array
    {
        $user = User::findOrFail($userId);

        // Get referral counts
        $totalReferrals = $user->referralsGiven()->count();
        $successfulReferrals = $user->referralsGiven()->completed()->count();
        $pendingReferrals = $user->referralsGiven()->pending()->count();

        // Get reward statistics
        $totalRewards = $user->referralRewards()->count();
        $claimedRewards = $user->referralRewards()->claimed()->count();
        $pendingRewards = $user->referralRewards()->pending()->count();

        // Get points statistics
        $totalPointsEarned = $user->referralRewards()
            ->where('reward_type', 'points')
            ->claimed()
            ->sum('reward_value');
        $pendingPoints = $user->referralRewards()
            ->where('reward_type', 'points')
            ->pending()
            ->sum('reward_value');

        $validAmount = (int) config('referral.reward_cashback_per_valid_student', 100000);
        $totalRewardValid = (int) $user->referralRewards()
            ->where('reward_type', ReferralReward::TYPE_CASHBACK)
            ->where('reward_value', $validAmount)
            ->sum('reward_value');

        return [
            'total_referrals' => $totalReferrals,
            'successful_referrals' => $successfulReferrals,
            'pending_referrals' => $pendingReferrals,
            'total_rewards' => $totalRewards,
            'claimed_rewards' => $claimedRewards,
            'pending_rewards' => $pendingRewards,
            'total_points_earned' => $totalPointsEarned,
            'total_cash_earned' => $user->referralRewards()
                ->where('reward_type', ReferralReward::TYPE_CASHBACK)
                ->sum('reward_value'),
            'pending_points' => $pendingPoints,
            'total_reward_valid' => $totalRewardValid, // Keep for backward compatibility if needed, or remove? Better keep but maybe it's less useful now.
            'total_reward_valid_points' => (int) $user->referralRewards()
                ->where('reward_type', ReferralReward::TYPE_POINTS)
                ->where('metadata->source', 'like', 'valid_student_%')
                ->sum('reward_value'),
            'total_reward_valid_cash' => (int) $user->referralRewards()
                ->where('reward_type', ReferralReward::TYPE_CASHBACK)
                ->where('metadata->source', 'like', 'valid_student_%')
                ->sum('reward_value'),
            'active_code' => $user->getActiveReferralCode(),
            'success_rate' => $totalReferrals > 0 ? round(($successfulReferrals / $totalReferrals) * 100, 1) : 0
        ];
    }

    /**
     * Get referral dashboard data for a user.
     */
    public function getReferralDashboard(int $userId): array
    {
        $user = User::findOrFail($userId);

        // Get or generate referral code
        $referralCode = $user->getActiveReferralCode();
        if (!$referralCode) {
            $referralCode = $this->generateReferralCode($userId);
        }

        // Get recent referrals
        $recentReferrals = $user->referralsGiven()
            ->with('referred:id,full_name,phone,created_at')
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($referral) {
                return [
                    'id' => $referral->id,
                    'referred_user' => $referral->referred->full_name,
                    'phone' => $referral->referred->phone,
                    'status' => $referral->status,
                    'completed_at' => $referral->completed_at,
                    'created_at' => $referral->created_at
                ];
            });

        // Get recent activities
        $recentActivities = $user->referralActivities()
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'type' => $activity->activity_type,
                    'description' => $activity->description,
                    'icon' => $activity->icon,
                    'created_at' => $activity->created_at
                ];
            });

        return [
            'referral_code' => $referralCode,
            'stats' => $this->getReferralStats($userId),
            'recent_referrals' => $recentReferrals,
            'recent_activities' => $recentActivities
        ];
    }

    /**
     * Generate rewards for a successful referral.
     */
    public function generateRewards(ReferralRelationship $referral): void
    {
        // Default reward configuration
        $rewardConfig = [
            'referrer_points' => 500,
            'referred_points' => 200,
            'referrer_discount' => 10, // 10% discount
            'referred_discount' => 5   // 5% discount
        ];

        // Generate rewards for referrer
        $referrerRewards = [
            [
                'type' => ReferralReward::TYPE_POINTS,
                'value' => $rewardConfig['referrer_points'],
                'expires_at' => now()->addMonths(6)
            ],
            [
                'type' => ReferralReward::TYPE_DISCOUNT,
                'value' => $rewardConfig['referrer_discount'],
                'expires_at' => now()->addMonths(3)
            ]
        ];

        // Generate rewards for referred user
        $referredRewards = [
            [
                'type' => ReferralReward::TYPE_POINTS,
                'value' => $rewardConfig['referred_points'],
                'expires_at' => now()->addMonths(6)
            ],
            [
                'type' => ReferralReward::TYPE_DISCOUNT,
                'value' => $rewardConfig['referred_discount'],
                'expires_at' => now()->addMonths(3)
            ]
        ];

        // Create rewards for referrer
        foreach ($referrerRewards as $rewardData) {
            ReferralReward::create([
                'referral_relationship_id' => $referral->id,
                'user_id' => $referral->referrer_id,
                'reward_type' => $rewardData['type'],
                'reward_value' => $rewardData['value'],
                'expires_at' => $rewardData['expires_at'],
                'metadata' => [
                    'source' => 'referral_bonus',
                    'referral_id' => $referral->id
                ]
            ]);
        }

        // Create rewards for referred user
        foreach ($referredRewards as $rewardData) {
            ReferralReward::create([
                'referral_relationship_id' => $referral->id,
                'user_id' => $referral->referred_id,
                'reward_type' => $rewardData['type'],
                'reward_value' => $rewardData['value'],
                'expires_at' => $rewardData['expires_at'],
                'metadata' => [
                    'source' => 'referral_welcome',
                    'referral_id' => $referral->id
                ]
            ]);
        }

        // Mark referral reward as given
        $referral->markRewardAsGiven();
    }

    /**
     * Create reward cashback for referrer when referred student has paid formulir.
     * Idempotent: no-op if relationship not found or cashback 100k already exists for this relationship.
     */
    public function createRewardForValidStudent(int $referredUserId): void
    {
        $referral = ReferralRelationship::where('referred_id', $referredUserId)->first();
        if (!$referral) {
            return;
        }

        // Check if reward already given (to avoid double rewards)
        if ($referral->reward_status === 'given' || $referral->reward_status === 'completed') {
            return;
        }

        // Get settings
        $condition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
        $rewardType = \App\Models\Settings::get('default_reward_type', 'points');
        
        $amount = 0;
        $dbRewardType = '';

        if ($rewardType === 'points') {
             $amount = (int) \App\Models\Settings::get('referral_reward_points', 100000);
             $dbRewardType = ReferralReward::TYPE_POINTS;
        } else {
             // Fallback to cashback
             $amount = (int) \App\Models\Settings::get('referral_reward_amount', 100000);
             $dbRewardType = ReferralReward::TYPE_CASHBACK;
        }

        // Double check DB for any reward from this source (redundancy check)
        // Check using metadata source which is unique for this event
        $exists = ReferralReward::where('referral_relationship_id', $referral->id)
            ->where('user_id', $referral->referrer_id)
            ->where('metadata->condition_matched', $condition) // More specific check
            ->exists();

        if ($exists) {
            return;
        }

        // Check if condition is met
        $isConditionMet = false;
        if ($condition === 'formulir') {
            $isConditionMet = Tagihan::where('user_id', $referredUserId)
                ->where('item_type', 'formulir')
                ->whereIn('status', ['paid', 'settlement'])
                ->exists();
        } elseif ($condition === 'term') {
            // Check if they paid term (daftar ulang)
            $isConditionMet = Tagihan::where('user_id', $referredUserId)
                ->where('item_type', 'term')
                ->whereIn('status', ['paid', 'settlement'])
                ->exists();
        }

        if (!$isConditionMet) {
            return;
        }

        ReferralReward::create([
            'referral_relationship_id' => $referral->id,
            'user_id' => $referral->referrer_id,
            'reward_type' => $dbRewardType,
            'reward_value' => $amount,
            // Status: Points usually auto-claimed or pending?
            // If points, maybe 'claimed' immediately if no approval needed? 
            // But 'pending' is safer, let admin approve if required.
            // Using EXISTING setting `referral_require_approval`?
            'status' => ReferralReward::STATUS_PENDING, 
            'expires_at' => null, // No expiry as requested
            'metadata' => [
                'source' => 'valid_student_' . $condition . '_paid',
                'referral_id' => $referral->id,
                'referred_user_id' => $referredUserId,
                'condition_matched' => $condition,
                'reward_type_config' => $rewardType
            ],
        ]);

        $referral->markRewardAsGiven();
        $referral->markAsCompleted();
    }

    /**
     * Claim a reward.
     */
    public function claimReward(int $rewardId, int $userId): bool
    {
        $reward = ReferralReward::where('id', $rewardId)
            ->where('user_id', $userId)
            ->first();

        if (!$reward) {
            throw new \Exception('Reward tidak ditemukan');
        }

        if (!$reward->isClaimable()) {
            throw new \Exception('Reward tidak dapat diklaim');
        }

        $success = $reward->claim();

        if ($success) {
            // Log activity
            ReferralActivity::log(
                $userId,
                ReferralActivity::TYPE_REWARD_CLAIMED,
                null,
                $reward->referral_relationship_id,
                [
                    'reward_id' => $rewardId,
                    'reward_type' => $reward->reward_type,
                    'reward_value' => $reward->reward_value
                ]
            );
        }

        return $success;
    }

    /**
     * Get available rewards for a user.
     */
    public function getAvailableRewards(int $userId): array
    {
        return ReferralReward::where('user_id', $userId)
            ->where('status', ReferralReward::STATUS_PENDING)
            ->notExpired()
            ->with('referralRelationship.referrer:id,full_name')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($reward) {
                return [
                    'id' => $reward->id,
                    'type' => $reward->reward_type,
                    'value' => $reward->reward_value,
                    'formatted_value' => $reward->formatted_value,
                    'expires_at' => $reward->expires_at,
                    'is_claimable' => $reward->isClaimable(),
                    'source' => $reward->metadata['source'] ?? 'referral',
                    'created_at' => $reward->created_at
                ];
            })
            ->toArray();
    }

    /**
     * Share referral code (log activity).
     */
    public function logReferralShare(int $userId, string $code, string $method = 'manual'): void
    {
        ReferralActivity::log(
            $userId,
            ReferralActivity::TYPE_CODE_SHARED,
            $code,
            null,
            ['share_method' => $method]
        );
    }

    /**
     * Get referral history for a user.
     */
    public function getReferralHistory(int $userId, int $limit = 20): array
    {
        $user = User::findOrFail($userId);

        return $user->referralsGiven()
            ->with([
                'referred:id,full_name,phone,created_at',
                'rewards' => function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                }
            ])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($referral) {
                return [
                    'id' => $referral->id,
                    'referral_code_used' => $referral->referral_code_used,
                    'referred_user' => [
                        'full_name' => $referral->referred->full_name ?? 'N/A',
                        'phone' => $referral->referred->phone ?? 'N/A'
                    ],
                    'status' => $referral->status,
                    'reward_status' => $referral->reward_status,
                    'reward_amount' => $referral->rewards->sum('reward_value'),
                    'points_earned' => $referral->rewards->where('reward_type', 'points')->sum('reward_value'),
                    'completed_at' => $referral->completed_at,
                    'created_at' => $referral->created_at,
                    'rewards' => $referral->rewards->map(function ($reward) {
                        return [
                            'type' => $reward->reward_type,
                            'value' => $reward->formatted_value,
                            'status' => $reward->status
                        ];
                    })
                ];
            })
            ->toArray();
    }

    /**
     * Get referral history with payment status (formulir) and totals.
     */
    public function getReferralHistoryWithPaymentStatus(int $userId, int $limit = 20): array
    {
        $user = User::findOrFail($userId);
        $relationships = $user->referralsGiven()
            ->with([
                'referred:id,full_name,phone,created_at',
                'rewards' => function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                }
            ])
            ->latest()
            ->get();

        $referredIds = $relationships->pluck('referred_id')->unique()->values()->all();
        $paidFormulirUserIds = [];
        if (!empty($referredIds)) {
            $condition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
            $itemType = ($condition === 'term') ? 'term' : 'formulir';

            $paidFormulirUserIds = Tagihan::whereIn('user_id', $referredIds)
                ->where('item_type', $itemType)
                ->whereIn('status', ['paid', 'settlement'])
                ->pluck('user_id')
                ->unique()
                ->flip()
                ->all();
        }

        $totalValid = 0;
        $totalTidakValid = 0;
        $activities = [];
        foreach ($relationships as $referral) {
            $referred = $referral->referred;
            if (!$referred) {
                continue;
            }
            $isValid = isset($paidFormulirUserIds[$referred->id]);
            if ($isValid) {
                $totalValid++;
            } else {
                $totalTidakValid++;
            }
            if (count($activities) < $limit) {
                $activities[] = [
                    'id' => $referral->id,
                    'referral_code_used' => $referral->referral_code_used,
                    'referred_user' => [
                        'full_name' => $referred->full_name ?? 'N/A',
                        'phone' => $referred->phone ?? 'N/A'
                    ],
                    'status' => $referral->status,
                    'reward_status' => $referral->reward_status,
                    'reward_amount' => $referral->rewards->sum('reward_value'),
                    'points_earned' => $referral->rewards->where('reward_type', 'points')->sum('reward_value'),
                    'completed_at' => $referral->completed_at,
                    'created_at' => $referral->created_at,
                    'status_bayar_pendaftaran' => $isValid ? 'Sudah Bayar' : 'Belum Bayar',
                    'is_valid' => $isValid,
                    'rewards' => $referral->rewards->map(function ($reward) {
                        return [
                            'type' => $reward->reward_type,
                            'value' => $reward->formatted_value,
                            'status' => $reward->status
                        ];
                    })->toArray()
                ];
            }
        }

        return [
            'activities' => $activities,
            'total_valid' => $totalValid,
            'total_tidak_valid' => $totalTidakValid,
        ];
    }

    /**
     * Get full list of referred students with payment status for staff.
     */
    public function getStaffReferralStudentsWithPayment(int $userId): array
    {
        $user = User::findOrFail($userId);
        $relationships = $user->referralsGiven()
            ->with(['referred.nomorPendaftaran:id,user_id,nomor'])
            ->orderBy('created_at')
            ->get();

        $referredIds = $relationships->pluck('referred_id')->unique()->values()->all();
        $paidFormulirUserIds = [];
        if (!empty($referredIds)) {
            $condition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
            $itemType = ($condition === 'term') ? 'term' : 'formulir';

            $paidFormulirUserIds = Tagihan::whereIn('user_id', $referredIds)
                ->where('item_type', $itemType)
                ->whereIn('status', ['paid', 'settlement'])
                ->pluck('user_id')
                ->unique()
                ->flip()
                ->all();
        }

        $usages = [];
        $totalValid = 0;
        $totalTidakValid = 0;
        $no = 1;
        foreach ($relationships as $rel) {
            $referred = $rel->referred;
            if (!$referred) {
                continue;
            }
            $isValid = isset($paidFormulirUserIds[$referred->id]);
            if ($isValid) {
                $totalValid++;
            } else {
                $totalTidakValid++;
            }
            $usages[] = [
                'no' => $no,
                'nama' => $referred->full_name ?? $referred->name ?? 'User #' . $referred->id,
                'nomor_pendaftaran' => $referred->nomorPendaftaran->nomor ?? '-',
                'phone' => $referred->phone ?? '-',
                'status_bayar_pendaftaran' => $isValid ? 'Sudah Bayar' : 'Belum Bayar',
                'status_bayar_value' => $isValid ? 'valid' : 'tidak_valid',
            ];
            $no++;
        }

        return [
            'usages' => $usages,
            'total_valid' => $totalValid,
            'total_tidak_valid' => $totalTidakValid,
        ];
    }

    /**
     * Get query for referred students with payment status for staff (DataTables).
     */
    public function getStaffReferralStudentsWithPaymentQuery(int $userId)
    {
        $condition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
        $itemType = ($condition === 'term') ? 'term' : 'formulir';

        return ReferralRelationship::where('referrer_id', $userId)
            ->with(['referred.nomorPendaftaran', 'referred'])
            ->select('referral_relationships.*')
            ->addSelect([
                'is_valid' => Tagihan::selectRaw('count(*)')
                    ->whereColumn('user_id', 'referral_relationships.referred_id')
                    ->where('item_type', $itemType)
                    ->whereIn('status', ['paid', 'settlement'])
                    ->limit(1)
            ]);
    }

    /**
     * Get query for referral history (DataTables).
     */
    public function getReferralHistoryQuery(int $userId)
    {
        return ReferralRelationship::where('referrer_id', $userId)
            ->with(['referred', 'rewards' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            }])
            ->select('referral_relationships.*');
    }

    /**
     * Deactivate a referral code.
     */
    public function deactivateReferralCode(int $userId, string $code): bool
    {
        $referralCode = UserReferralCode::where('user_id', $userId)
            ->where('referral_code', $code)
            ->first();

        if (!$referralCode) {
            throw new \Exception('Kode referal tidak ditemukan');
        }

        $success = $referralCode->deactivate();

        if ($success) {
            ReferralActivity::log(
                $userId,
                ReferralActivity::TYPE_CODE_DEACTIVATED,
                $code
            );
        }

        return $success;
    }

    /**
     * Reactivate a referral code.
     */
    public function reactivateReferralCode(int $userId, string $code): bool
    {
        $referralCode = UserReferralCode::where('user_id', $userId)
            ->where('referral_code', $code)
            ->first();

        if (!$referralCode) {
            throw new \Exception('Kode referal tidak ditemukan');
        }

        $success = $referralCode->activate();

        if ($success) {
            ReferralActivity::log(
                $userId,
                ReferralActivity::TYPE_CODE_ACTIVATED,
                $code
            );
        }

        return $success;
    }

    /**
     * Fix activities that don't have relationships by creating them from metadata.
     */
    public function fixActivitiesWithoutRelationships(): array
    {
        $fixed = [];
        $errors = [];

        // Find activities with referral_used type that don't have relationships
        $activities = ReferralActivity::where('activity_type', ReferralActivity::TYPE_REFERRAL_USED)
            ->where(function ($query) {
                $query->whereNull('referral_relationship_id')
                    ->orWhereNotExists(function ($subQuery) {
                        $subQuery->select(\DB::raw(1))
                            ->from('referral_relationships')
                            ->whereColumn('referral_relationships.id', 'referral_activities.referral_relationship_id');
                    });
            })
            ->whereNotNull('referral_code')
            ->whereNotNull('metadata')
            ->get();

        foreach ($activities as $activity) {
            try {
                $metadata = $activity->metadata;
                $referredUserId = $metadata['referred_user_id'] ?? null;
                $referralCode = $activity->referral_code;
                $referrerId = $activity->user_id;

                if (!$referredUserId || !$referralCode || !$referrerId) {
                    $errors[] = "Activity ID {$activity->id}: Missing required data";
                    continue;
                }

                // Check if relationship already exists
                $existingRel = ReferralRelationship::where('referrer_id', $referrerId)
                    ->where('referred_id', $referredUserId)
                    ->where('referral_code_used', $referralCode)
                    ->first();

                if ($existingRel) {
                    // Update activity to link to existing relationship
                    $activity->update(['referral_relationship_id' => $existingRel->id]);
                    $fixed[] = "Activity ID {$activity->id}: Linked to existing relationship ID {$existingRel->id}";
                    continue;
                }

                // Create new relationship
                $relationship = DB::transaction(function () use ($referrerId, $referredUserId, $referralCode, $activity) {
                    $rel = ReferralRelationship::create([
                        'referrer_id' => $referrerId,
                        'referred_id' => $referredUserId,
                        'referral_code_used' => $referralCode,
                        'status' => ReferralRelationship::STATUS_PENDING,
                        'completed_at' => null
                    ]);

                    // Update activity to link to new relationship
                    $activity->update(['referral_relationship_id' => $rel->id]);

                    return $rel;
                });

                $fixed[] = "Activity ID {$activity->id}: Created relationship ID {$relationship->id}";
            } catch (\Exception $e) {
                $errors[] = "Activity ID {$activity->id}: " . $e->getMessage();
            }
        }

        return [
            'fixed' => $fixed,
            'errors' => $errors,
            'total_checked' => $activities->count(),
            'total_fixed' => count($fixed),
            'total_errors' => count($errors)
        ];
    }
}
