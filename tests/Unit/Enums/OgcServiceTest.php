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

it('tryFrom returns null for unsupported services', function () {
    expect(OgcService::tryFrom('WCS'))->toBeNull()
        ->and(OgcService::tryFrom(''))->toBeNull()
        ->and(OgcService::tryFrom('wms'))->toBeNull(); // case-sensitive
});

it('only exposes WMS and WFS cases', function () {
    expect(OgcService::cases())->toHaveCount(2)
        ->and(OgcService::cases())->toBe([OgcService::Wms, OgcService::Wfs]);
});

it('every case has a non-empty label', function (OgcService $service) {
    expect($service->label())->not->toBe('');
})->with([OgcService::Wms, OgcService::Wfs]);

it('every case has a non-empty backing value', function (OgcService $service) {
    expect($service->value)->not->toBe('');
})->with(OgcService::cases());

it('case values are uppercase 3-letter codes', function (OgcService $service) {
    expect($service->value)->toMatch('/^[A-Z]{3}$/');
})->with(OgcService::cases());
