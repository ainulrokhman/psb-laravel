<?php

namespace App\Providers;

use App\Services\BiodataService;
use App\Services\Impl\BiodataServiceImpl;
use Illuminate\Support\ServiceProvider;

class BiodataServiceProvider extends ServiceProvider
{
    public array $singletons = [
        BiodataService::class => BiodataServiceImpl::class
    ];

    public function provides(): array
    {
        return [BiodataService::class];
    }
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
