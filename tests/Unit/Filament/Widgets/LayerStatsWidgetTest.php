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
