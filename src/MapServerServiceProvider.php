<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver;

use Illuminate\Support\ServiceProvider;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

final class MapServerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mapserver.php', 'mapserver');

        $this->app->singleton(MapServerManager::class, function ($app) {
            return new MapServerManager($app);
        });

        $this->app->alias(MapServerManager::class, 'mapserver');

        $this->app->bind(MapFileLoaderInterface::class, function ($app) {
            return $app->make(MapServerManager::class)->loader();
        });

        $this->app->bind(MapRendererInterface::class, function ($app) {
            return $app->make(MapServerManager::class)->renderer();
        });

        $this->app->bind(LayerManagerInterface::class, function ($app) {
            return $app->make(MapServerManager::class)->layers();
        });

        $this->app->bind(MapFileLoader::class, function ($app) {
            /** @var MapFileLoaderInterface&MapFileLoader $loader */
            $loader = $app->make(MapServerManager::class)->loader();

            return $loader;
        });

        $this->app->bind(MapRenderer::class, function ($app) {
            /** @var MapRendererInterface&MapRenderer $renderer */
            $renderer = $app->make(MapServerManager::class)->renderer();

            return $renderer;
        });

        $this->app->bind(LayerManager::class, function ($app) {
            /** @var LayerManagerInterface&LayerManager $layers */
            $layers = $app->make(MapServerManager::class)->layers();

            return $layers;
        });

        $this->app->singleton(OgcRequestFactory::class);

        $this->app->bind(WmsHandler::class, function ($app) {
            return new WmsHandler(
                $app->make(MapFileLoader::class),
                $app->make(OgcRequestFactory::class),
            );
        });

        $this->app->bind(WfsHandler::class, function ($app) {
            return new WfsHandler(
                $app->make(MapFileLoader::class),
                $app->make(OgcRequestFactory::class),
            );
        });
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

        if (! extension_loaded('mapscript')) {
            $this->app->make('log')->warning(
                'The php_mapscript extension is not loaded. MapServer features will not be available.'
            );
        }
    }
}
