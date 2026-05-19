<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\MapServerManager;

it('can be instantiated', function () {
    $manager = app(MapServerManager::class);

    expect($manager)->toBeInstanceOf(MapServerManager::class);
});

it('returns the default connection name', function () {
    $manager = app(MapServerManager::class);

    expect($manager->getDefaultConnection())->toBe('main');
});

it('falls back to "main" when no default is configured', function () {
    config()->set('mapserver.default', null);

    expect(app(MapServerManager::class)->getDefaultConnection())->toBe('main');
});

it('respects an explicitly configured default connection name', function () {
    config()->set('mapserver.default', 'cadastre');

    expect(app(MapServerManager::class)->getDefaultConnection())->toBe('cadastre');
});

it('resolves renderer from manager', function () {
    config()->set('mapserver.maps.main.mapfile', __DIR__.'/../Fixtures/test.map');
    $manager = app(MapServerManager::class);

    expect($manager->renderer())->toBeInstanceOf(MapRendererInterface::class);
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('resolves layers from manager', function () {
    config()->set('mapserver.maps.main.mapfile', __DIR__.'/../Fixtures/test.map');
    $manager = app(MapServerManager::class);

    expect($manager->layers())->toBeInstanceOf(LayerManagerInterface::class);
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('resolves loader from manager', function () {
    config()->set('mapserver.maps.main.mapfile', __DIR__.'/../Fixtures/test.map');
    $manager = app(MapServerManager::class);

    expect($manager->loader())->toBeInstanceOf(MapFileLoaderInterface::class);
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('supports named connections', function () {
    config()->set('mapserver.maps.custom', [
        'mapfile' => __DIR__.'/../Fixtures/minimal.map',
    ]);
    $manager = app(MapServerManager::class);

    $result = $manager->connection('custom');

    expect($result)->toBeInstanceOf(MapServerManager::class);
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('is registered as singleton', function () {
    $first = app(MapServerManager::class);
    $second = app(MapServerManager::class);

    expect($first)->toBe($second);
});

it('is aliased as mapserver', function () {
    $manager = app('mapserver');

    expect($manager)->toBeInstanceOf(MapServerManager::class);
});
