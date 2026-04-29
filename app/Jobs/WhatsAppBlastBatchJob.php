<?php

namespace App\Jobs;

use App\Models\User;
use App\Jobs\WhatsAppBlastJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;

class WhatsAppBlastBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $minDelaySeconds;
    protected $maxDelaySeconds;
    protected $batchId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $minDelaySeconds, int $maxDelaySeconds)
    {
        $this->minDelaySeconds = $minDelaySeconds;
        $this->maxDelaySeconds = $maxDelaySeconds;
        $this->batchId = 'whatsapp_blast_' . uniqid();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Get count of santri users with phone numbers
            $totalUsers = User::santri()
                ->withPhone()
                ->count();

            if ($totalUsers === 0) {
                Log::warning('No santri users found for WhatsApp blast');
                return;
            }

            // Initialize batch status
            $this->initializeBatchStatus($totalUsers);

            Log::info('Starting WhatsApp blast batch', [
                'batch_id' => $this->batchId,
                'total_users' => $totalUsers,
                'min_delay' => $this->minDelaySeconds,
                'max_delay' => $this->maxDelaySeconds
            ]);

            // Dispatch individual jobs one by one to avoid memory issues
            $userIds = User::santri()
                ->withPhone()
                ->pluck('id')
                ->toArray();

            $jobs = [];
            foreach ($userIds as $userId) {
                $jobs[] = new WhatsAppBlastJob(
                    $userId,
                    $this->minDelaySeconds,
                    $this->maxDelaySeconds,
                    $this->batchId
                );
            }

            // Dispatch batch
            $batch = Bus::batch($jobs)
                ->name("WhatsApp Blast - {$this->batchId}")
                ->onQueue('whatsapp-blast')
                ->allowFailures()
                ->then(function (Batch $batch) {
                    $this->handleBatchCompletion($batch);
                })
                ->catch(function (Batch $batch, \Throwable $e) {
                    $this->handleBatchFailure($batch, $e);
                })
                ->finally(function (Batch $batch) {
                    $this->handleBatchFinally($batch);
                })
                ->dispatch();

            Log::info('WhatsApp blast batch dispatched', [
                'batch_id' => $this->batchId,
                'batch_job_id' => $batch->id,
                'total_jobs' => count($jobs)
            ]);
        } catch (\Exception $e) {
            Log::error('WhatsApp blast batch job failed', [
                'batch_id' => $this->batchId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $this->updateBatchStatus('failed', [
                'reason' => 'Batch initialization failed: ' . $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Initialize batch status in cache
     */
    private function initializeBatchStatus(int $totalUsers): void
    {
        $cacheKey = "whatsapp_blast_batch_{$this->batchId}";
        $batchData = [
            'batch_id' => $this->batchId,
            'status' => 'initializing',
            'total_users' => $totalUsers,
            'completed' => 0,
            'failed' => 0,
            'pending' => $totalUsers,
            'started_at' => now()->toISOString(),
            'completed_at' => null,
            'results' => []
        ];

        Cache::put($cacheKey, $batchData, 7200); // Store for 2 hours

        // Store batch ID in cache keys list
        $cacheKeys = Cache::get('whatsapp_blast_batch_keys', []);
        if (!in_array($this->batchId, $cacheKeys)) {
            $cacheKeys[] = $this->batchId;
            Cache::put('whatsapp_blast_batch_keys', $cacheKeys, 7200);
        }
    }

    /**
     * Handle batch completion
     */
    private function handleBatchCompletion(Batch $batch): void
    {
        Log::info('WhatsApp blast batch completed', [
            'batch_id' => $this->batchId,
            'batch_job_id' => $batch->id,
            'total_jobs' => $batch->totalJobs,
            'processed_jobs' => $batch->processedJobs(),
            'failed_jobs' => $batch->failedJobs
        ]);

        $this->updateBatchStatus('completed', [
            'batch_job_id' => $batch->id,
            'total_jobs' => $batch->totalJobs,
            'processed_jobs' => $batch->processedJobs(),
            'failed_jobs' => $batch->failedJobs
        ]);
    }

    /**
     * Handle batch failure
     */
    private function handleBatchFailure(Batch $batch, \Throwable $e): void
    {
        Log::error('WhatsApp blast batch failed', [
            'batch_id' => $this->batchId,
            'batch_job_id' => $batch->id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        $this->updateBatchStatus('failed', [
            'batch_job_id' => $batch->id,
            'reason' => 'Batch failed: ' . $e->getMessage()
        ]);
    }

    /**
     * Handle batch finally
     */
    private function handleBatchFinally(Batch $batch): void
    {
        Log::info('WhatsApp blast batch finished', [
            'batch_id' => $this->batchId,
            'batch_job_id' => $batch->id,
            'total_jobs' => $batch->totalJobs,
            'processed_jobs' => $batch->processedJobs(),
            'failed_jobs' => $batch->failedJobs
        ]);

        $this->updateBatchStatus('finished', [
            'batch_job_id' => $batch->id,
            'total_jobs' => $batch->totalJobs,
            'processed_jobs' => $batch->processedJobs(),
            'failed_jobs' => $batch->failedJobs,
            'completed_at' => now()->toISOString()
        ]);
    }

    /**
     * Update batch status in cache
     */
    private function updateBatchStatus(string $status, array $data = []): void
    {
        $cacheKey = "whatsapp_blast_batch_{$this->batchId}";
        $batchData = Cache::get($cacheKey, []);

        $batchData['status'] = $status;
        $batchData = array_merge($batchData, $data);

        if ($status === 'completed' || $status === 'finished') {
            $batchData['completed_at'] = now()->toISOString();
        }

        Cache::put($cacheKey, $batchData, 7200); // Store for 2 hours
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('WhatsApp blast batch job failed permanently', [
            'batch_id' => $this->batchId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);

        $this->updateBatchStatus('failed', [
            'reason' => 'Batch job failed: ' . $exception->getMessage()
        ]);
    }
}
