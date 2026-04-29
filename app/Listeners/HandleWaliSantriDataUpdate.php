<?php

namespace App\Listeners;

use App\Events\WaliSantriDataUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleWaliSantriDataUpdate
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(WaliSantriDataUpdated $event): void
    {
        // 1. Clear the API cache immediately
        \Illuminate\Support\Facades\Cache::forget('wali_santri_api_data');

        // 2. Dispatch the job to notify the target application via webhook
        \App\Jobs\SendWaliSantriWebhookJob::dispatch();
    }
}
