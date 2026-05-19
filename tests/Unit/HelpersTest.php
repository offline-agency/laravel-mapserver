<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Facades\MapServer;
use OfflineAgency\LaravelMapserver\MapServerManager;

it('exposes a global mapserver() helper returning the manager', function () {
    expect(function_exists('mapserver'))->toBeTrue()
        ->and(mapserver())->toBeInstanceOf(MapServerManager::class);
});

it('returns the same singleton instance', function () {
    expect(mapserver())->toBe(mapserver());
});

it('forwards the connection name to the manager', function () {
    config()->set('mapserver.maps.alt', ['mapfile' => '']);

    $manager = mapserver('alt');

    expect($manager)->toBeInstanceOf(MapServerManager::class);
})->skip(fn () => ! extension_loaded('mapscript'), 'connection bootstraps a loader which requires the mapscript extension');

it('returns the same manager as resolving from the container', function () {
    expect(mapserver())->toBe(app(MapServerManager::class));
});

it('null arguments behave the same as omitting them', function () {
    expect(mapserver(null))->toBe(mapserver());
});

it('exposes the same instance as the MapServer facade root', function () {
    expect(mapserver())->toBe(MapServer::getFacadeRoot());
});

it('the mapserver() function is defined in the global namespace', function () {
    $reflection = new ReflectionFunction('mapserver');

    expect($reflection->getNamespaceName())->toBe('');
});

it('the mapserver() function accepts an optional nullable string', function () {
    $reflection = new ReflectionFunction('mapserver');
    $param = $reflection->getParameters()[0];

    expect($reflection->getNumberOfParameters())->toBe(1)
        ->and($param->isOptional())->toBeTrue()
        ->and((string) $param->getType())->toContain('string');
});

it('the mapserver() function returns a MapServerManager', function () {
    $reflection = new ReflectionFunction('mapserver');

    expect((string) $reflection->getReturnType())
        ->toBe(MapServerManager::class);
});

it('mapserver() is idempotent across many calls', function () {
    $first = mapserver();
    for ($i = 0; $i < 10; $i++) {
        expect(mapserver())->toBe($first);
    }
});

it('the helpers.php file is loaded into the global function table', function () {
    expect(function_exists('mapserver'))->toBeTrue();
});
