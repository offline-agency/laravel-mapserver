<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver;

use Illuminate\Support\ServiceProvider;

final class MapServerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mapserver.php', 'mapserver');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/mapserver.php' => config_path('mapserver.php'),
            ], 'mapserver-config');
        }

        if (config('mapserver.ogc.enabled')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/mapserver.php');
        }
    }
}
