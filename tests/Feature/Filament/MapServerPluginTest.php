<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\MapServerPlugin;
use OfflineAgency\LaravelMapserver\Filament\Pages\MapViewer;
use OfflineAgency\LaravelMapserver\Filament\Widgets\LayerStatsWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\MapPreviewWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\OgcRequestsWidget;

it('has a stable plugin id', function () {
    expect(MapServerPlugin::make()->getId())->toBe('mapserver');
});

it('exposes the widget classes', function () {
    $classes = [
        MapViewer::class,
        MapPreviewWidget::class,
        LayerStatsWidget::class,
        OgcRequestsWidget::class,
    ];

    foreach ($classes as $class) {
        expect(class_exists($class))->toBeTrue();
    }
});

it('provides OGC endpoints from the widget', function () {
    config()->set('mapserver.ogc.enabled', true);
    config()->set('mapserver.ogc.prefix', 'gis');

    $widget = new OgcRequestsWidget;
    $endpoints = $widget->getEndpoints();

    expect($endpoints)
        ->toMatchArray([
            'enabled' => true,
            'prefix' => 'gis',
            'wms' => '/gis/wms',
            'wfs' => '/gis/wfs',
        ]);
});
