<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\Widgets\LayerStatsWidget;

it('returns zeroed stats when the mapserver manager cannot resolve layers', function () {
    config()->set('mapserver.maps.main.mapfile', '');

    $stats = (new LayerStatsWidget)->getStats();

    expect($stats)->toBe([
        'total' => 0,
        'enabled' => 0,
        'byType' => [],
    ]);
});

it('returns the documented array shape', function () {
    $stats = (new LayerStatsWidget)->getStats();

    expect(array_keys($stats))->toBe(['total', 'enabled', 'byType']);
});

it('returns integer total and enabled counters', function () {
    $stats = (new LayerStatsWidget)->getStats();

    expect($stats['total'])->toBeInt()
        ->and($stats['enabled'])->toBeInt();
});

it('byType is always an array', function () {
    expect((new LayerStatsWidget)->getStats()['byType'])->toBeArray();
});

it('class is final', function () {
    expect((new ReflectionClass(LayerStatsWidget::class))->isFinal())->toBeTrue();
});
