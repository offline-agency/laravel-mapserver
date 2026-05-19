<?php

declare(strict_types=1);

use Filament\Contracts\Plugin;
use Filament\Pages\Page;
use Filament\Widgets\Widget;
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

it('implements the Filament Plugin contract', function () {
    expect(MapServerPlugin::make())->toBeInstanceOf(Plugin::class);
});

it('all advertised widget classes extend Filament Widget', function () {
    foreach ([MapPreviewWidget::class, LayerStatsWidget::class, OgcRequestsWidget::class] as $widget) {
        expect(is_subclass_of($widget, Widget::class))->toBeTrue();
    }
});

it('MapViewer page extends Filament Page', function () {
    expect(is_subclass_of(MapViewer::class, Page::class))->toBeTrue();
});

it('reports zero stats when no mapfile is configured', function () {
    config()->set('mapserver.maps.main.mapfile', '');

    $stats = (new LayerStatsWidget)->getStats();

    expect($stats['total'])->toBe(0)
        ->and($stats['enabled'])->toBe(0)
        ->and($stats['byType'])->toBe([]);
});
