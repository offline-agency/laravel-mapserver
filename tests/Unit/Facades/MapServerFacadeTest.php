<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Facades\MapServer;
use OfflineAgency\LaravelMapserver\MapServerManager;

it('resolves the MapServerManager from the container', function () {
    expect(MapServer::getFacadeRoot())->toBeInstanceOf(MapServerManager::class);
});

it('forwards getDefaultConnection() to the underlying manager', function () {
    config()->set('mapserver.default', 'primary');

    expect(MapServer::getDefaultConnection())->toBe('primary');
});

it('falls back to "main" when no default is configured', function () {
    config()->set('mapserver.default', null);

    expect(MapServer::getDefaultConnection())->toBe('main');
});

it('is a final class', function () {
    expect((new ReflectionClass(MapServer::class))->isFinal())->toBeTrue();
});

it('declares the documented method docblocks', function () {
    $doc = (new ReflectionClass(MapServer::class))->getDocComment();

    expect((string) $doc)
        ->toContain('@method static MapServerManager connection')
        ->toContain('@method static MapRendererInterface renderer')
        ->toContain('@method static LayerManagerInterface layers')
        ->toContain('@method static MapFileLoaderInterface loader')
        ->toContain('@method static MapIntrospectorInterface introspector')
        ->toContain('@method static string getDefaultConnection()');
});

it('uses "mapserver" as its facade accessor', function () {
    $method = (new ReflectionClass(MapServer::class))->getMethod('getFacadeAccessor');
    $method->setAccessible(true);

    expect($method->invoke(null))->toBe('mapserver');
});

it('round-trips through the container alias', function () {
    expect(MapServer::getFacadeRoot())->toBe(app('mapserver'));
});
