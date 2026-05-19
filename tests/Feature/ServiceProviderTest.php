<?php

declare(strict_types=1);
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\MapServerManager;
use OfflineAgency\LaravelMapserver\MapServerServiceProvider;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;

it('merges config', function () {
    expect(config('mapserver.default'))->toBe('main')
        ->and(config('mapserver.ogc.enabled'))->toBeFalse()
        ->and(config('mapserver.ogc.prefix'))->toBe('mapserver');
});

it('has default maps configuration', function () {
    expect(config('mapserver.maps'))->toBeArray()
        ->and(config('mapserver.maps.main'))->toBeArray()
        ->and(config('mapserver.maps.main.mapfile'))->toBe('');
});

it('does not register routes when ogc is disabled', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes());

    $mapserverRoutes = $routes->filter(function ($route) {
        return str_starts_with($route->uri(), 'mapserver/') || $route->uri() === 'mapserver';
    });

    expect($mapserverRoutes)->toBeEmpty();
});

it('registers mapserver view namespace', function () {
    expect(view()->exists('mapserver::welcome'))->toBeTrue();
});

it('registers the artisan commands when running in console', function () {
    $commands = array_keys(Artisan::all());

    expect($commands)
        ->toContain('mapserver:install')
        ->toContain('mapserver:validate')
        ->toContain('mapserver:layers');
});

it('exposes publishable groups for config, views and openapi', function () {
    $config = ServiceProvider::pathsToPublish(
        MapServerServiceProvider::class,
        'mapserver-config',
    );
    $views = ServiceProvider::pathsToPublish(
        MapServerServiceProvider::class,
        'mapserver-views',
    );
    $openapi = ServiceProvider::pathsToPublish(
        MapServerServiceProvider::class,
        'mapserver-openapi',
    );

    expect($config)->not->toBeEmpty()
        ->and($views)->not->toBeEmpty()
        ->and($openapi)->not->toBeEmpty();
});

it('binds the MapServerManager as a singleton aliased to mapserver', function () {
    $a = app('mapserver');
    $b = app(MapServerManager::class);

    expect($a)->toBe($b)
        ->and($a)->toBeInstanceOf(MapServerManager::class);
});

it('binds the OgcRequestFactory as a singleton', function () {
    $a = app(OgcRequestFactory::class);
    $b = app(OgcRequestFactory::class);

    expect($a)->toBe($b);
});

it('exposes the four paths section in config', function () {
    expect(config('mapserver.paths'))->toBeArray()
        ->and(config('mapserver.paths'))->toHaveKeys(['fonts', 'symbols', 'projections', 'temp']);
});

it('disables the api surface by default', function () {
    expect(config('mapserver.api.enabled'))->toBeFalse()
        ->and(config('mapserver.api.prefix'))->toBe('mapserver/api');
});

it('disables the openapi surface by default', function () {
    expect(config('mapserver.openapi.enabled'))->toBeFalse()
        ->and(config('mapserver.openapi.path'))->toBe('api-docs');
});

it('configures the OGC middleware as an array', function () {
    expect(config('mapserver.ogc.middleware'))->toBeArray();
});

it('configures the API middleware as an array', function () {
    expect(config('mapserver.api.middleware'))->toBeArray();
});

it('defaults debug mode to false', function () {
    expect(config('mapserver.debug'))->toBeFalse();
});

it('keeps the main map connection in the default config', function () {
    $maps = config('mapserver.maps');

    expect($maps)->toBeArray()
        ->and(array_key_exists('main', $maps))->toBeTrue();
});

it('defaults fonts, symbols and projections paths to empty strings', function () {
    expect(config('mapserver.paths.fonts'))->toBe('')
        ->and(config('mapserver.paths.symbols'))->toBe('')
        ->and(config('mapserver.paths.projections'))->toBe('');
});

it('defaults the OGC middleware to ["web"]', function () {
    expect(config('mapserver.ogc.middleware'))->toBe(['web']);
});

it('defaults the API middleware to ["api"]', function () {
    expect(config('mapserver.api.middleware'))->toBe(['api']);
});

it('default main connection mapfile is empty', function () {
    expect(config('mapserver.maps.main.mapfile'))->toBe('');
});

it('default OGC prefix is "mapserver"', function () {
    expect(config('mapserver.ogc.prefix'))->toBe('mapserver');
});

it('default OpenAPI path is "api-docs"', function () {
    expect(config('mapserver.openapi.path'))->toBe('api-docs');
});

it('binds MapFileLoaderInterface to a closure (lazy-resolved)', function () {
    expect(app()->bound(MapFileLoaderInterface::class))->toBeTrue();
});

it('binds MapRendererInterface to a closure (lazy-resolved)', function () {
    expect(app()->bound(MapRendererInterface::class))->toBeTrue();
});

it('binds LayerManagerInterface to a closure (lazy-resolved)', function () {
    expect(app()->bound(LayerManagerInterface::class))->toBeTrue();
});

it('binds MapIntrospectorInterface to a closure (lazy-resolved)', function () {
    expect(app()->bound(MapIntrospectorInterface::class))->toBeTrue();
});
