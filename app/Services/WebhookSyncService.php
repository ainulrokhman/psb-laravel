<?php

namespace App\Services;

interface WebhookSyncService
{
    /**
     * Send synchronization notification to the target application.
     *
     * @param array $payload
     * @return bool
     */
    public function sendSyncNotification(array $payload): bool;
}
