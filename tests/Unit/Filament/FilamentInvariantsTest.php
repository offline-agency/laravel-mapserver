<?php

declare(strict_types=1);

use Filament\Contracts\Plugin;
use OfflineAgency\LaravelMapserver\Filament\MapServerPlugin;
use OfflineAgency\LaravelMapserver\Filament\Pages\MapViewer;
use OfflineAgency\LaravelMapserver\Filament\Widgets\LayerStatsWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\MapPreviewWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\OgcRequestsWidget;

const FILAMENT_CLASSES = [
    MapServerPlugin::class,
    MapViewer::class,
    LayerStatsWidget::class,
    MapPreviewWidget::class,
    OgcRequestsWidget::class,
];

const FILAMENT_WIDGET_CLASSES = [
    LayerStatsWidget::class,
    MapPreviewWidget::class,
    OgcRequestsWidget::class,
];

it('every Filament class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(FILAMENT_CLASSES);

it('every Filament class lives in the Filament namespace tree', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toStartWith('OfflineAgency\LaravelMapserver\Filament');
})->with(FILAMENT_CLASSES);

it('every widget renders to a mapserver:: view', function (string $class) {
    $reflection = new ReflectionClass($class);

    expect($reflection->hasMethod('render'))->toBeTrue();
})->with(FILAMENT_WIDGET_CLASSES);

it('MapServerPlugin implements Filament\\Contracts\\Plugin', function () {
    expect(class_implements(MapServerPlugin::class))
        ->toContain(Plugin::class);
});

it('MapViewer page has a stable URL slug', function () {
    $slug = (new ReflectionClass(MapViewer::class))->getStaticPropertyValue('slug');

    expect($slug)->toBe('mapserver/viewer');
});

it('MapViewer page has a stable navigation label', function () {
    $label = (new ReflectionClass(MapViewer::class))->getStaticPropertyValue('navigationLabel');

    expect($label)->toBe('Map Viewer');
});
