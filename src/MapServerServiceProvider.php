<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use OfflineAgency\LaravelMapserver\Console\InstallCommand;
use OfflineAgency\LaravelMapserver\Console\ListLayersCommand;
use OfflineAgency\LaravelMapserver\Console\ValidateMapFileCommand;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsGetMapTileCache;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

final class MapServerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mapserver.php', 'mapserver');

        $this->app->singleton(MapServerManager::class, function (Application $app) {
            return new MapServerManager($app);
        });

        $this->app->alias(MapServerManager::class, 'mapserver');

        $this->app->bind(MapFileLoaderInterface::class, function (Application $app) {
            return $app->make(MapServerManager::class)->loader();
        });

        $this->app->bind(MapRendererInterface::class, function (Application $app) {
            return $app->make(MapServerManager::class)->renderer();
        });

        $this->app->bind(LayerManagerInterface::class, function (Application $app) {
            return $app->make(MapServerManager::class)->layers();
        });

        $this->app->bind(MapFileLoader::class, function (Application $app) {
            /** @var MapFileLoaderInterface&MapFileLoader $loader */
            $loader = $app->make(MapServerManager::class)->loader();

            return $loader;
        });

        $this->app->bind(MapRenderer::class, function (Application $app) {
            /** @var MapRendererInterface&MapRenderer $renderer */
            $renderer = $app->make(MapServerManager::class)->renderer();

            return $renderer;
        });

        $this->app->bind(LayerManager::class, function (Application $app) {
            /** @var LayerManagerInterface&LayerManager $layers */
            $layers = $app->make(MapServerManager::class)->layers();

            return $layers;
        });

        $this->app->bind(MapIntrospectorInterface::class, function (Application $app) {
            return $app->make(MapServerManager::class)->introspector();
        });

        $this->app->bind(MapIntrospector::class, function (Application $app) {
            /** @var MapIntrospectorInterface&MapIntrospector $introspector */
            $introspector = $app->make(MapServerManager::class)->introspector();

            return $introspector;
        });

        $this->app->singleton(OgcRequestFactory::class);

        $this->app->singleton(WmsGetMapTileCache::class, function (Application $app) {
            $defaultConnection = is_string(config('mapserver.default')) ? config('mapserver.default') : 'main';
            $cacheEnabled = config('mapserver.ogc.wms_tile_cache') ?? config("mapserver.maps.{$defaultConnection}.cache", false);
            $configuredTtl = config("mapserver.maps.{$defaultConnection}.cache_ttl", 3600);
            $ttl = is_numeric($configuredTtl) ? (int) $configuredTtl : 3600;
            /** @var list<int> $tileSizes */
            $tileSizes = config('mapserver.ogc.wms_tile_sizes', [512]);

            return new WmsGetMapTileCache(
                $app->make(MapFileLoaderInterface::class),
                (bool) $cacheEnabled,
                $ttl,
                $tileSizes,
            );
        });

        $this->app->bind(WmsHandler::class, function (Application $app) {
            /** @var string $cacheControl */
            $cacheControl = config('mapserver.ogc.wms_tile_cache_control', 'public');

            return new WmsHandler(
                $app->make(MapFileLoader::class),
                $app->make(OgcRequestFactory::class),
                $app->make(WmsGetMapTileCache::class),
                $cacheControl,
                $this->mapfileRoot(),
            );
        });

        $this->app->bind(WfsHandler::class, function (Application $app) {
            return new WfsHandler(
                $app->make(MapFileLoaderInterface::class),
                $app->make(OgcRequestFactory::class),
                $this->mapfileRoot(),
            );
        });
    }

    /**
     * Root directory from which per-request map= mapfiles may be served.
     */
    private function mapfileRoot(): string
    {
        $root = config('mapserver.paths.mapfile_root', '/mapfiles');

        return is_string($root) ? $root : '/mapfiles';
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'mapserver');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/mapserver.php' => config_path('mapserver.php'),
            ], 'mapserver-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/mapserver'),
            ], 'mapserver-views');

            $this->publishes([
                __DIR__.'/../docs/openapi.yaml' => base_path('docs/mapserver-openapi.yaml'),
            ], 'mapserver-openapi');

            $this->commands([
                InstallCommand::class,
                ValidateMapFileCommand::class,
                ListLayersCommand::class,
            ]);
        }

        if (config('mapserver.ogc.enabled')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/mapserver.php');

            $defaultConnection = is_string(config('mapserver.default')) ? config('mapserver.default') : 'main';
            $mapfile = config("mapserver.maps.{$defaultConnection}.mapfile");
            if (empty($mapfile)) {
                $this->app->make('log')->warning(
                    "MapServer OGC endpoints are enabled but no mapfile is configured for the '{$defaultConnection}' connection."
                );
            }
        }

        if (config('mapserver.openapi.enabled')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/openapi.php');
        }

        if (config('mapserver.api.enabled')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

    }
}
