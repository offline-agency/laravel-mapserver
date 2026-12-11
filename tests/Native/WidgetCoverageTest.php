<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\Widgets\LayerStatsWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\MapPreviewWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\OgcRequestsWidget;

it('counts the layers of the default connection by type and status', function () {
    config()->set('mapserver.maps.main.mapfile', (string) realpath(__DIR__.'/../Fixtures/render.map'));

    expect((new LayerStatsWidget)->getStats())->toBe([
        'total' => 1,
        'enabled' => 1,
        'byType' => ['polygon' => 1],
    ]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('counts only ON and DEFAULT layers as enabled', function () {
    config()->set('mapserver.maps.main.mapfile', (string) realpath(__DIR__.'/../Fixtures/layer-attrs.map'));

    $stats = (new LayerStatsWidget)->getStats();
    $layers = mapserver()->layers()->all();
    $expectedEnabled = $layers->filter(fn ($layer) => in_array($layer->status->value, ['on', 'default'], true))->count();

    expect($stats['total'])->toBe($layers->count())
        ->and($stats['enabled'])->toBe($expectedEnabled)
        ->and(array_sum($stats['byType']))->toBe($layers->count());
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('renders each widget with its package view', function (string $widget, string $view) {
    $rendered = (new $widget)->render();

    expect($rendered->name())->toBe($view)
        ->and($rendered->getData())->toBe([]);
})->with([
    'layer stats' => [LayerStatsWidget::class, 'mapserver::filament.widgets.layer-stats'],
    'map preview' => [MapPreviewWidget::class, 'mapserver::filament.widgets.map-preview'],
    'ogc requests' => [OgcRequestsWidget::class, 'mapserver::filament.widgets.ogc-requests'],
]);
