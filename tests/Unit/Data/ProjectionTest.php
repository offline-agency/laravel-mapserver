<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Exceptions\InvalidProjectionException;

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

it('accepts init= format', function () {
    $proj = new Projection('init=epsg:4326');

    expect($proj->toMapScriptString())->toBe('init=epsg:4326');
});

it('throws for empty definition', function () {
    new Projection('');
})->throws(InvalidProjectionException::class);

it('throws for invalid definition format', function () {
    new Projection('invalid-projection');
})->throws(InvalidProjectionException::class);

it('accepts the +init= prefix', function () {
    $proj = new Projection('+init=epsg:3857');

    expect($proj->definition)->toBe('+init=epsg:3857')
        ->and($proj->toMapScriptString())->toBe('+init=epsg:3857');
});

it('detects EPSG:4326-family codes as geographic', function (string $def) {
    expect((new Projection($def))->isGeographic())->toBeTrue();
})->with(['EPSG:4326', 'EPSG:4301', 'EPSG:4399']);

it('rejects definitions with whitespace-only prefix mismatch', function () {
    new Projection(' EPSG:4326');
})->throws(InvalidProjectionException::class);

it('rejects lowercase epsg prefix', function () {
    new Projection('epsg:4326');
})->throws(InvalidProjectionException::class);

it('extracts the EPSG numeric code in the mapscript init string', function () {
    expect((new Projection('EPSG:3857'))->toMapScriptString())->toBe('init=epsg:3857')
        ->and((new Projection('EPSG:25832'))->toMapScriptString())->toBe('init=epsg:25832');
});

it('is geographic for EPSG:43xx codes (heuristic)', function (string $def) {
    expect((new Projection($def))->isGeographic())->toBeTrue();
})->with([
    'EPSG:4300',
    'EPSG:4326',
    'EPSG:4399',
]);

it('is not geographic for projected EPSG codes', function (string $def) {
    expect((new Projection($def))->isGeographic())->toBeFalse();
})->with([
    'EPSG:3857',
    'EPSG:25832',
    'EPSG:32633',
    'EPSG:2154',
    'EPSG:3035',
]);

it('preserves the proj string verbatim when not EPSG-prefixed', function (string $def) {
    expect((new Projection($def))->toMapScriptString())->toBe($def);
})->with([
    '+proj=merc +datum=WGS84',
    '+proj=lcc +lat_1=49 +lat_2=77',
    'init=epsg:3857',
    '+init=epsg:25832',
]);

it('treats a +proj= projection containing longlat as geographic', function () {
    expect((new Projection('+proj=longlat +ellps=WGS84 +datum=WGS84'))->isGeographic())->toBeTrue();
});

it('uses the raw definition for all accepted non-EPSG prefixes', function () {
    expect((new Projection('init=epsg:4326'))->toMapScriptString())->toBe('init=epsg:4326')
        ->and((new Projection('+init=epsg:4326'))->toMapScriptString())->toBe('+init=epsg:4326')
        ->and((new Projection('+proj=longlat'))->toMapScriptString())->toBe('+proj=longlat');
});
