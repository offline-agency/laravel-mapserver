<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\Projection;

it('can be constructed with a definition', function () {
    $proj = new Projection('EPSG:4326');

    expect($proj->definition)->toBe('EPSG:4326');
});

it('detects geographic projections from EPSG code', function () {
    expect((new Projection('EPSG:4326'))->isGeographic())->toBeTrue()
        ->and((new Projection('EPSG:4269'))->isGeographic())->toBeFalse()
        ->and((new Projection('EPSG:3857'))->isGeographic())->toBeFalse();
});

it('detects geographic projections from proj string', function () {
    expect((new Projection('+proj=longlat +datum=WGS84'))->isGeographic())->toBeTrue()
        ->and((new Projection('+proj=merc +datum=WGS84'))->isGeographic())->toBeFalse();
});

it('converts EPSG code to mapscript init string', function () {
    $proj = new Projection('EPSG:4326');

    expect($proj->toMapScriptString())->toBe('init=epsg:4326');
});

it('returns raw definition for non-EPSG projections', function () {
    $proj = new Projection('+proj=merc +datum=WGS84');

    expect($proj->toMapScriptString())->toBe('+proj=merc +datum=WGS84');
});
