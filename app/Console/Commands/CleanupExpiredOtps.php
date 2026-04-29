<?php

namespace App\Console\Commands;

use App\Services\OtpService;
use Illuminate\Console\Command;

class CleanupExpiredOtps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'otp:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired OTP records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $otpService = app(OtpService::class);
        $deletedCount = $otpService->cleanupExpiredOtps();

        $this->info("Cleaned up {$deletedCount} expired OTP records.");

        return Command::SUCCESS;
    }
}
