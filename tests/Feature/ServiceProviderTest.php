<?php

declare(strict_types=1);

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
