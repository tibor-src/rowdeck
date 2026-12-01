<?php

namespace App\Providers;

use App\Desktop\FilePicker;
use App\Desktop\NativeFilePicker;
use App\Support\ViteAssets;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FilePicker::class, NativeFilePicker::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (filter_var(config('nativephp-internal.running'), FILTER_VALIDATE_BOOLEAN)) {
            ViteAssets::disableHotReload();
            ViteAssets::assertProductionManifest();
        }
    }
}
