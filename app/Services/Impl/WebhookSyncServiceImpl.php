<?php

namespace App\Services\Impl;

use App\Services\WebhookSyncService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookSyncServiceImpl implements WebhookSyncService
{
    /**
     * @inheritDoc
     */
    public function sendSyncNotification(array $payload): bool
    {
        $url = config('services.sync_target.webhook_url');
        $secret = config('services.sync_target.webhook_secret');

        if (!$url) {
            Log::warning('WebhookSyncService: SYNC_TARGET_WEBHOOK_URL is not set.');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'X-Webhook-Secret' => $secret,
                'Accept' => 'application/json',
            ])->post($url, $payload);

            if ($response->successful()) {
                Log::info('WebhookSyncService: Notification sent successfully to ' . $url);
                return true;
            }

            Log::error('WebhookSyncService: Failed to send notification. Status: ' . $response->status() . ' Body: ' . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error('WebhookSyncService: Exception occurred: ' . $e->getMessage());
            return false;
        }
    }
}
