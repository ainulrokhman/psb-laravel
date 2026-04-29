<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserReferralCode;
use App\Models\ReferralRelationship;
use App\Models\ReferralReward;
use App\Models\ReferralActivity;
use Illuminate\Support\Facades\DB;

interface ReferralService
{
    /**
     * Generate a referral code for a user.
     */
    public function generateReferralCode(int $userId): string;

    /**
     * Validate a referral code.
     */
    public function validateReferralCode(string $code): ?User;

    /**
     * Process a referral during user registration.
     */
    public function processReferral(int $referredUserId, string $referralCode): ?ReferralRelationship;

    /**
     * Get referral statistics for a user.
     */
    public function getReferralStats(int $userId): array;

    /**
     * Get referral dashboard data for a user.
     */
    public function getReferralDashboard(int $userId): array;

    /**
     * Generate rewards for a successful referral.
     */
    public function generateRewards(ReferralRelationship $referral): void;

    /**
     * Create reward 100k (cashback) for referrer when referred student has paid formulir.
     * Idempotent: no-op if relationship not found or reward already exists.
     */
    public function createRewardForValidStudent(int $referredUserId): void;

    /**
     * Claim a reward.
     */
    public function claimReward(int $rewardId, int $userId): bool;

    /**
     * Get available rewards for a user.
     */
    public function getAvailableRewards(int $userId): array;

    /**
     * Share referral code (log activity).
     */
    public function logReferralShare(int $userId, string $code, string $method = 'manual'): void;

    /**
     * Get referral history for a user.
     */
    public function getReferralHistory(int $userId, int $limit = 20): array;

    /**
     * Get referral history with payment status (formulir) and totals.
     * Returns ['activities' => [...], 'total_valid' => int, 'total_tidak_valid' => int].
     */
    public function getReferralHistoryWithPaymentStatus(int $userId, int $limit = 20): array;

    /**
     * Get full list of referred students with payment status for staff.
     * Returns ['usages' => [...], 'total_valid' => int, 'total_tidak_valid' => int].
     */
    /**
     * Get full list of referred students with payment status for staff.
     * Returns ['usages' => [...], 'total_valid' => int, 'total_tidak_valid' => int].
     */
    public function getStaffReferralStudentsWithPayment(int $userId): array;

    /**
     * Get query for referred students with payment status for staff (DataTables).
     */
    public function getStaffReferralStudentsWithPaymentQuery(int $userId);

    /**
     * Get query for referral history (DataTables).
     */
    public function getReferralHistoryQuery(int $userId);

    /**
     * Deactivate a referral code.
     */
    public function deactivateReferralCode(int $userId, string $code): bool;

    /**
     * Reactivate a referral code.
     */
    public function reactivateReferralCode(int $userId, string $code): bool;

    /**
     * Fix activities that don't have relationships by creating them from metadata.
     */
    public function fixActivitiesWithoutRelationships(): array;
}
