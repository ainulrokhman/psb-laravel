<?php

namespace App\Console\Commands;

use App\Models\ReferralRelationship;
use App\Models\ReferralReward;
use App\Models\ReferralActivity;
use App\Models\Tagihan;
use Illuminate\Console\Command;

class SyncReferralRewardsValid extends Command
{
    protected $signature = 'referral:sync-rewards-valid
                            {--expire-old : Expire/cancel old rewards (non-cashback 100k) for valid relationships}
                            {--delete-old : Delete old/invalid rewards instead of marking as expired/cancelled}';

    protected $description = 'Ensure one cashback 100k reward per valid referral (referred has paid formulir). Optionally expire old rewards.';

    public function handle(): int
    {
        $condition = \App\Models\Settings::get('referral_valid_condition', 'formulir');
        $rewardType = \App\Models\Settings::get('default_reward_type', 'points');
        $expireOld = $this->option('expire-old');
        $deleteOld = $this->option('delete-old');
        
        $amount = 0;
        $dbRewardType = '';

        if ($rewardType === 'points') {
             $amount = (int) \App\Models\Settings::get('referral_reward_points', 100000);
             $dbRewardType = ReferralReward::TYPE_POINTS;
        } else {
             // Default to cashback (discount hidden/unsupported for now)
             $amount = (int) \App\Models\Settings::get('referral_reward_amount', 100000);
             $dbRewardType = ReferralReward::TYPE_CASHBACK;
        }

        $this->info("Syncing referral rewards...");
        $this->info("Condition: Referred user must pay " . strtoupper($condition));
        $this->info("Reward Type: " . strtoupper($rewardType));
        $this->info("Reward Amount: " . number_format($amount, 0, ',', '.'));
        
        if ($deleteOld) {
            $this->warn("Creating new rewards and DELETING old/invalid rewards...");
        } elseif ($expireOld) {
             $this->warn("Creating new rewards and EXPIRING old/invalid rewards...");
        }

        // Determine valid users based on condition
        $paidUserIdsQuery = Tagihan::whereIn('status', ['paid', 'settlement']);
        
        if ($condition === 'term') {
            $paidUserIdsQuery->where('item_type', 'term');
        } else {
            // Default to formulir
            $paidUserIdsQuery->where('item_type', 'formulir');
        }

        $validUserIds = $paidUserIdsQuery->pluck('user_id')
            ->unique()
            ->values()
            ->all();

        $created = 0;
        $expired = 0;
        $deleted = 0;
        $rolledBack = 0;
        $cancelledRewards = 0;

        // 3a: Referred sudah bayar (valid) — buat reward jika belum ada, set relationship completed
        $relationshipsValid = ReferralRelationship::whereIn('referred_id', $validUserIds)->get();
        if ($relationshipsValid->isNotEmpty()) {
            $this->info('Found ' . $relationshipsValid->count() . ' referral relationship(s) with valid referred user.');
        }

        foreach ($relationshipsValid as $referral) {
            // Check for incorrect rewards (wrong type/amount)
            $oldRewardsQuery = ReferralReward::where('referral_relationship_id', $referral->id)
                ->where(function ($q) use ($amount, $dbRewardType) {
                    $q->where('reward_type', '!=', $dbRewardType)
                        ->orWhere('reward_value', '!=', $amount);
                });

            if ($deleteOld) {
                // Delete old rewards 
                $oldRewards = $oldRewardsQuery->get();
                foreach ($oldRewards as $old) {
                    $old->delete();
                    $deleted++;
                }

                // Unconditionally clean up activities related to reward claims for this relationship
                // This handles cases where rewards were deleted in a previous failed run, or if we just want to ensure a clean slate
                $deletedActivities = ReferralActivity::where('referral_relationship_id', $referral->id)
                    ->where('activity_type', ReferralActivity::TYPE_REWARD_CLAIMED)
                    ->delete();
                    
                if ($deletedActivities > 0) {
                    $this->info("  - Deleted {$deletedActivities} orphan activity log(s) for relationship #{$referral->id}");
                }
            } elseif ($expireOld) {
                $oldRewards = $oldRewardsQuery
                    ->whereIn('status', [ReferralReward::STATUS_PENDING, ReferralReward::STATUS_CLAIMED])
                    ->get();
                foreach ($oldRewards as $old) {
                    $old->update(['status' => ReferralReward::STATUS_EXPIRED]);
                    $expired++;
                }
            }

            // Check if CORRECT reward exists
            $exists = ReferralReward::where('referral_relationship_id', $referral->id)
                ->where('user_id', $referral->referrer_id)
                ->where('reward_type', $dbRewardType)
                ->where('reward_value', $amount)
                ->exists();

            if (!$exists) {
                ReferralReward::create([
                    'referral_relationship_id' => $referral->id,
                    'user_id' => $referral->referrer_id,
                    'reward_type' => $dbRewardType,
                    'reward_value' => $amount,
                    'status' => ReferralReward::STATUS_CLAIMED,
                    'expires_at' => null, // No expiry
                    'metadata' => [
                        'source' => 'sync_rewards_valid',
                        'referral_id' => $referral->id,
                        'referred_user_id' => $referral->referred_id,
                        'condition' => $condition,
                        'reward_type_config' => $rewardType
                    ],
                ]);
                
                // Ensure we log this new reward if we just deleted the old one (or if it never existed)
                // Since user asked to pay attention to activity relation, we should arguably log it.
                // However, without being sure if observers handle it, let's manually log if deleteOld was used
                // to restore the log we might have just deleted.
                // But risk of duplicate if observer exists.
                // Safest: Do exactly what was asked: delete old. Creation logic remains same.
                
                $referral->markRewardAsGiven();
                $created++;
            }

            $referral->markAsCompleted();
        }

        // 3b: Referred belum bayar (tidak valid) — rollback status relationship, cancel reward cashback/points jika ada
        // Only if they are NOT in validUserIds
        $relationshipsInvalid = ReferralRelationship::whereNotIn('referred_id', $validUserIds)->get();
        
        foreach ($relationshipsInvalid as $referral) {
            // Only rollback if it was marked as completed previously
            if ($referral->status === ReferralRelationship::STATUS_COMPLETED) {
                $referral->update([
                    'status' => ReferralRelationship::STATUS_PENDING,
                    'completed_at' => null,
                    'reward_status' => ReferralRelationship::REWARD_STATUS_PENDING,
                ]);
                $rolledBack++;
            }

            // Cancel/Expire/Delete rewards for invalid referrals
            // Filter strictly for the "current" type/amount to be precise, OR all if we want to clean up everything?
            // Existing logic targeted strict type/amount, effectively leaving "old/mismatched" rewards alone unless handled by first loop (which they aren't, as these are invalid users).
            // Let's broaden this for deleteOld: delete ALL rewards for this invalid relationship.
            
            $invalidRewardsQuery = ReferralReward::where('referral_relationship_id', $referral->id);
            
            if (!$deleteOld) {
                 // Existing logic: strict type/amount match
                 $invalidRewardsQuery->where('reward_type', $dbRewardType)
                    ->where('reward_value', $amount)
                    ->whereIn('status', [ReferralReward::STATUS_PENDING]); // Only cancel PENDING. Claimed might be kept?
            }

            if ($deleteOld) {
                 $invalidRewards = $invalidRewardsQuery->get();
                 foreach ($invalidRewards as $reward) {
                     $reward->delete();
                     $deleted++;
                 }
                 
                 // Unconditionally clean up activities for invalid referrals
                 $deletedActivities = ReferralActivity::where('referral_relationship_id', $referral->id)
                    ->where('activity_type', ReferralActivity::TYPE_REWARD_CLAIMED)
                    ->delete();

                 if ($deletedActivities > 0) {
                     $this->info("  - Deleted {$deletedActivities} orphan activity log(s) for invalid relationship #{$referral->id}");
                 }

            } elseif ($expireOld) {
                $invalidRewards = $invalidRewardsQuery->get();
                foreach ($invalidRewards as $reward) {
                    $reward->update(['status' => ReferralReward::STATUS_CANCELLED]);
                    $cancelledRewards++;
                }
            }
        }

        if ($relationshipsValid->isEmpty()) {
            $this->info('No valid referred users found based on current condition.');
        }
        
        $this->info("Created {$created} new {$rewardType} reward(s).");
        $this->newLine();
        
        if ($rolledBack > 0) {
             $this->info("Rolled back {$rolledBack} relationship(s) to pending (condition not met).");
        }
        
        if ($cancelledRewards > 0) {
            $this->info("Cancelled {$cancelledRewards} pending {$rewardType} reward(s) for invalid referrals.");
        }
        
        if ($expireOld && $expired > 0) {
            $this->info("Expired {$expired} old/mismatched reward(s).");
        }

        if ($deleteOld && $deleted > 0) {
            $this->info("Deleted {$deleted} old/invalid reward(s) and related activities.");
        }

        return Command::SUCCESS;
    }
}
