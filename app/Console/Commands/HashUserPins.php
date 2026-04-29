<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HashUserPins extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:hash-pins {--force : Force hashing without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hash all plain text PINs in the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for users with plain text PINs...');

        // Count users with plain text PINs
        $totalCount = User::where('pin', 'not like', '$2y$%')->count();

        if ($totalCount === 0) {
            $this->info('No plain text PINs found. All PINs are already hashed.');
            return Command::SUCCESS;
        }

        $this->warn("Found {$totalCount} user(s) with plain text PINs.");

        if (!$this->option('force')) {
            if (!$this->confirm('Do you want to hash all plain text PINs?')) {
                $this->info('Operation cancelled.');
                return Command::FAILURE;
            }
        }

        $batchSize = 100; // Process 100 users at a time
        $totalBatches = ceil($totalCount / $batchSize);

        $this->info("Processing {$totalCount} users in {$totalBatches} batches (batch size: {$batchSize})...");
        $this->newLine();

        $hashedCount = 0;
        $failedCount = 0;
        $currentBatch = 0;

        // Process users in chunks/batches
        User::where('pin', 'not like', '$2y$%')
            ->chunk($batchSize, function ($users) use (&$hashedCount, &$failedCount, &$currentBatch, $batchSize, $totalBatches) {
                $currentBatch++;
                $batchStart = microtime(true);

                $this->info("Processing Batch {$currentBatch}/{$totalBatches} ({$users->count()} users)...");

                try {
                    // Prepare all hashed PINs first (paralel bisa dilakukan di sini jika perlu)
                    $updates = [];
                    $hashStart = microtime(true);

                    foreach ($users as $user) {
                        $updates[] = [
                            'id' => $user->id,
                            'hashed_pin' => Hash::make($user->pin)
                        ];
                    }

                    $hashTime = round(microtime(true) - $hashStart, 2);

                    // Bulk update with single transaction
                    $updateStart = microtime(true);
                    DB::transaction(function () use ($updates, &$hashedCount) {
                        // Build CASE WHEN statement for bulk update
                        $cases = [];
                        $ids = [];
                        $params = [];

                        foreach ($updates as $index => $update) {
                            $cases[] = "WHEN id = ? THEN ?";
                            $ids[] = $update['id'];
                            $params[] = $update['id'];
                            $params[] = $update['hashed_pin'];
                        }

                        $idsPlaceholder = implode(',', array_fill(0, count($ids), '?'));
                        $casesString = implode(' ', $cases);

                        // Single query to update all users in batch
                        DB::update(
                            "UPDATE users SET pin = CASE {$casesString} END WHERE id IN ({$idsPlaceholder})",
                            array_merge($params, $ids)
                        );

                        $hashedCount += count($updates);
                    });

                    $updateTime = round(microtime(true) - $updateStart, 2);
                    $totalTime = round(microtime(true) - $batchStart, 2);

                    $this->comment("✓ Batch {$currentBatch}: Hash {$hashTime}s + Update {$updateTime}s = {$totalTime}s ({$users->count()} users)");
                } catch (\Exception $e) {
                    $failedCount += $users->count();
                    $this->error("✗ Batch {$currentBatch} failed: " . $e->getMessage());
                }

                $this->newLine();
            });

        $this->newLine();
        $this->info("=== Summary ===");
        $this->info("Total processed: {$totalCount}");
        $this->info("Successfully hashed: {$hashedCount}");
        if ($failedCount > 0) {
            $this->warn("Failed: {$failedCount}");
        }
        $this->info("===============");

        return Command::SUCCESS;
    }
}
