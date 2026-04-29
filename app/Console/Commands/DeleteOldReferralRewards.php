<?php

namespace App\Console\Commands;

use App\Models\ReferralReward;
use Illuminate\Console\Command;

class DeleteOldReferralRewards extends Command
{
    protected $signature = 'referral:delete-old-rewards
                            {--dry-run : Show count only, do not delete}';

    protected $description = 'Delete referral rewards that are not valid student cashback (cashback 100k).';

    public function handle(): int
    {
        $amount = (int) config('referral.reward_cashback_per_valid_student', 100000);
        $dryRun = $this->option('dry-run');

        $toDelete = ReferralReward::where(function ($q) use ($amount) {
            $q->where('reward_type', '!=', ReferralReward::TYPE_POINTS)
                ->orWhere('reward_value', '!=', $amount);
        });

        $count = $toDelete->count();

        if ($count === 0) {
            $this->info('No old rewards to delete.');
            return Command::SUCCESS;
        }

        if ($dryRun) {
            $this->info("Would delete {$count} old reward record(s). Run without --dry-run to delete.");
            return Command::SUCCESS;
        }

        $toDelete->delete();
        $this->info("Deleted {$count} old reward record(s). Only cashback Rp " . number_format($amount, 0, ',', '.') . " (valid student) remain.");

        return Command::SUCCESS;
    }
}
