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
