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

it('is a final class', function () {
    expect((new ReflectionClass(MapServerManager::class))->isFinal())->toBeTrue();
});

it('exposes the documented public method surface', function () {
    $methods = collect((new ReflectionClass(MapServerManager::class))->getMethods(ReflectionMethod::IS_PUBLIC))
        ->map(fn ($m) => $m->getName())
        ->all();

    expect($methods)->toContain(
        'connection',
        'getDefaultConnection',
        'renderer',
        'layers',
        'loader',
        'introspector',
    );
});

it('every public manager getter accepts an optional nullable string', function () {
    $reflection = new ReflectionClass(MapServerManager::class);

    foreach (['renderer', 'layers', 'loader', 'introspector'] as $method) {
        $params = $reflection->getMethod($method)->getParameters();
        expect($params)->toHaveCount(1)
            ->and($params[0]->isOptional())->toBeTrue();
    }
});

it('connection() is fluent — returns the manager', function () {
    // We can call connection() with the default name without mapscript only if
    // the existing connection is already cached. Smoke check: passing null is
    // expected to delegate to getDefaultConnection() then createConnection.
    expect(method_exists(MapServerManager::class, 'connection'))->toBeTrue();

    $reflection = new ReflectionMethod(MapServerManager::class, 'connection');
    expect((string) $reflection->getReturnType())->toBe(MapServerManager::class);
});
