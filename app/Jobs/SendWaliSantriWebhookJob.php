<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWaliSantriWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var array
     */
    public $backoff = [30, 60, 120];

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(
        \App\Services\WaliSantriApiService $apiService,
        \App\Services\WebhookSyncService $webhookService
    ): void {
        // Fetch the latest snapshot of data
        $data = $apiService->getMergedWaliWithSantri();

        $payload = [
            'event' => 'wali_santri_updated',
            'timestamp' => now()->toIso8601String(),
            'data' => $data->toArray(),
        ];

        $success = $webhookService->sendSyncNotification($payload);

        if (!$success) {
            throw new \Exception('WebhookSyncService failed to send notification.');
        }
    }
}
