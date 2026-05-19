<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\Widgets\OgcRequestsWidget;

it('builds endpoint URLs from the configured prefix', function () {
    config()->set('mapserver.ogc.enabled', true);
    config()->set('mapserver.ogc.prefix', 'gis');

    $endpoints = (new OgcRequestsWidget)->getEndpoints();

    expect($endpoints)->toBe([
        'enabled' => true,
        'prefix' => 'gis',
        'wms' => '/gis/wms',
        'wfs' => '/gis/wfs',
    ]);
});

it('falls back to the default prefix when none is configured', function () {
    config()->set('mapserver.ogc.enabled', false);
    config()->set('mapserver.ogc.prefix', null);

    $endpoints = (new OgcRequestsWidget)->getEndpoints();

    expect($endpoints['enabled'])->toBeFalse()
        ->and($endpoints['prefix'])->toBe('mapserver')
        ->and($endpoints['wms'])->toBe('/mapserver/wms')
        ->and($endpoints['wfs'])->toBe('/mapserver/wfs');
});

it('coerces the enabled flag to a boolean', function () {
    config()->set('mapserver.ogc.enabled', 1);

    expect((new OgcRequestsWidget)->getEndpoints()['enabled'])->toBeTrue();
});

it('falls back to default prefix when the configured value is not a string', function () {
    config()->set('mapserver.ogc.prefix', ['array', 'value']);

    expect((new OgcRequestsWidget)->getEndpoints()['prefix'])->toBe('mapserver');
});

it('builds endpoint URIs from the configured prefix even when nested with slashes', function () {
    config()->set('mapserver.ogc.prefix', 'maps/v1');

    $endpoints = (new OgcRequestsWidget)->getEndpoints();

    expect($endpoints['wms'])->toBe('/maps/v1/wms')
        ->and($endpoints['wfs'])->toBe('/maps/v1/wfs');
});

it('returns the documented array shape', function () {
    $endpoints = (new OgcRequestsWidget)->getEndpoints();

    expect(array_keys($endpoints))->toBe(['enabled', 'prefix', 'wms', 'wfs']);
});

it('prefix is always a string', function () {
    expect((new OgcRequestsWidget)->getEndpoints()['prefix'])->toBeString();
});

it('enabled is always a boolean', function () {
    expect((new OgcRequestsWidget)->getEndpoints()['enabled'])->toBeBool();
});
