<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\OgcService;

it('has WMS and WFS cases with OGC string values', function () {
    expect(OgcService::Wms->value)->toBe('WMS')
        ->and(OgcService::Wfs->value)->toBe('WFS');
});

it('can be constructed from OGC service strings', function () {
    expect(OgcService::from('WMS'))->toBe(OgcService::Wms)
        ->and(OgcService::from('WFS'))->toBe(OgcService::Wfs);
});

it('exposes human readable labels', function () {
    expect(OgcService::Wms->label())->toBe('Web Map Service')
        ->and(OgcService::Wfs->label())->toBe('Web Feature Service');
});
