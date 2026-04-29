<?php

namespace App\Providers;

use App\Services\WhatsApp\Contracts\PhoneFormatterContract;
use App\Services\WhatsApp\Contracts\WhatsAppClientContract;
use App\Services\WhatsApp\PhoneFormatter;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppBlastService;
use App\Services\WhatsAppBroadcastService;
use App\Services\OtpService;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider untuk binding seluruh komponen WhatsApp.
 * Semua konfigurasi API di-resolve di satu titik — tidak perlu Config::get() di setiap service.
 */
class WhatsAppServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register bindings.
     */
    public function register(): void
    {
        // 1. HTTP Client — singleton agar konfigurasi dibaca sekali
        $this->app->singleton(WhatsAppClientContract::class, function ($app) {
            return new WhatsAppClient(
                apiUrl:   config('whatsapp.api_url', ''),
                timeout:  (int) config('whatsapp.timeout', 30),
                username: config('whatsapp.username', ''),
                password: config('whatsapp.password', ''),
                authType: config('whatsapp.auth_type', 'basic'),
                deviceId: config('whatsapp.device_id', ''),
            );
        });

        // 2. Phone Formatter — stateless, singleton aman
        $this->app->singleton(PhoneFormatterContract::class, PhoneFormatter::class);

        // 3. Blast Service — inject contracts (bukan concrete classes)
        $this->app->singleton(WhatsAppBlastService::class);

        // 4. Broadcast/Message Service — inject contracts
        $this->app->singleton(WhatsAppBroadcastService::class);

        // 5. OTP Service — bergantung pada WhatsAppBroadcastService
        $this->app->singleton(OtpService::class);
    }

    /**
     * Daftarkan service yang di-provide agar Laravel bisa lazy-load.
     */
    public function provides(): array
    {
        return [
            WhatsAppClientContract::class,
            PhoneFormatterContract::class,
            WhatsAppBlastService::class,
            WhatsAppBroadcastService::class,
            OtpService::class,
        ];
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
