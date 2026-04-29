<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Services\JenjangService;
use App\Services\Impl\JenjangServiceImpl;
use App\Services\JenjangKategoriService;
use App\Services\Impl\JenjangKategoriServiceImpl;
use App\Services\ReferralService;
use App\Services\Impl\ReferralServiceImpl;
use App\Helpers\SettingsHelper;
use App\Helpers\ThemeHelper;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(JenjangService::class, JenjangServiceImpl::class);
        $this->app->singleton(JenjangKategoriService::class, JenjangKategoriServiceImpl::class);
        $this->app->singleton(ReferralService::class, ReferralServiceImpl::class);
        $this->app->singleton(\App\Services\WaliSantriApiService::class, \App\Services\Impl\WaliSantriApiServiceImpl::class);
        $this->app->singleton(\App\Services\WebhookSyncService::class, \App\Services\Impl\WebhookSyncServiceImpl::class);
        $this->app->singleton(\App\Services\PaymentApiService::class, \App\Services\Impl\PaymentApiServiceImpl::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ensure cache directories exist
        $this->ensureCacheDirectoriesExist();
        
        // Share app settings globally with all views
        View::composer('*', function ($view) {
            $view->with('appSettings', SettingsHelper::getAppSettings());
            $view->with('themeSettings', ThemeHelper::getThemeSettings());
            $view->with('themeCSS', ThemeHelper::generateThemeCSS());
        });
    }

    /**
     * Ensure all required cache directories exist
     */
    protected function ensureCacheDirectoriesExist(): void
    {
        $directories = [
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
        ];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                @mkdir($directory, 0755, true);
            }
        }
    }
}
