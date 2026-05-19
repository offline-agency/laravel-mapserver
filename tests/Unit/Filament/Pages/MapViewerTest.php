<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\Pages\MapViewer;
use OfflineAgency\LaravelMapserver\MapServerManager;

it('populates connections and selects the default on mount', function () {
    config()->set('mapserver.default', 'main');
    config()->set('mapserver.maps', [
        'main' => ['mapfile' => '/maps/main.map'],
        'secondary' => ['mapfile' => '/maps/secondary.map'],
        'broken' => 'not-an-array',
    ]);

    $page = new MapViewer;
    $page->mount(app(MapServerManager::class));

    expect($page->selectedConnection)->toBe('main')
        ->and($page->connections)->toHaveCount(3)
        ->and($page->connections[0])->toBe(['name' => 'main', 'mapfile' => '/maps/main.map'])
        ->and($page->connections[1])->toBe(['name' => 'secondary', 'mapfile' => '/maps/secondary.map'])
        ->and($page->connections[2])->toBe(['name' => 'broken', 'mapfile' => '']);
});

it('exposes the bundled view path', function () {
    expect((new MapViewer)->getView())->toBe('mapserver::filament.pages.map-viewer');
});

it('handles an empty maps config gracefully', function () {
    config()->set('mapserver.maps', []);

    $page = new MapViewer;
    $page->mount(app(MapServerManager::class));

    expect($page->connections)->toBe([]);
});

it('handles a non-array maps config without throwing', function () {
    config()->set('mapserver.maps', 'not-an-array');

    $page = new MapViewer;
    $page->mount(app(MapServerManager::class));

    expect($page->connections)->toBe([]);
});

it('honors a non-default selected connection from config', function () {
    config()->set('mapserver.default', 'secondary');
    config()->set('mapserver.maps', [
        'main' => ['mapfile' => '/a.map'],
        'secondary' => ['mapfile' => '/b.map'],
    ]);

    $page = new MapViewer;
    $page->mount(app(MapServerManager::class));

    expect($page->selectedConnection)->toBe('secondary');
});

it('preserves the order of connections from config', function () {
    config()->set('mapserver.maps', [
        'zebra' => ['mapfile' => '/z.map'],
        'apple' => ['mapfile' => '/a.map'],
        'mango' => ['mapfile' => '/m.map'],
    ]);

    $page = new MapViewer;
    $page->mount(app(MapServerManager::class));

    expect(array_column($page->connections, 'name'))
        ->toBe(['zebra', 'apple', 'mango']);
});

it('exposes view data with the documented keys', function () {
    config()->set('mapserver.maps', ['main' => ['mapfile' => '/x.map']]);

    $page = new MapViewer;
    $page->mount(app(MapServerManager::class));

    $method = (new ReflectionClass($page))->getMethod('getViewData');
    $method->setAccessible(true);
    $data = $method->invoke($page);

    expect($data)->toHaveKeys(['connections', 'selectedConnection']);
});
