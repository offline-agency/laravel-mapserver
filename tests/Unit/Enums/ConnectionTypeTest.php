<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\ConnectionType;

it('has the correct number of cases', function () {
    expect(ConnectionType::cases())->toHaveCount(12);
});

it('converts to the MapServer 8 MS_CONNECTION_TYPE value and back', function (ConnectionType $type, int $expected) {
    expect($type->toMapScript())->toBe($expected);
    expect(ConnectionType::fromMapScript($expected))->toBe($type);
})->with([
    'Local = MS_SHAPEFILE' => [ConnectionType::Local, 1],
    'SDE = MS_UNUSED_2' => [ConnectionType::SDE, 3],
    'OGR = MS_OGR' => [ConnectionType::OGR, 4],
    'PostGIS = MS_POSTGIS' => [ConnectionType::PostGIS, 6],
    'WMS = MS_WMS' => [ConnectionType::WMS, 7],
    'OracleSpatial = MS_ORACLESPATIAL' => [ConnectionType::OracleSpatial, 8],
    'WFS = MS_WFS' => [ConnectionType::WFS, 9],
    'Plugin = MS_PLUGIN' => [ConnectionType::Plugin, 13],
    'Union = MS_UNION' => [ConnectionType::Union, 14],
    'Contour = MS_CONTOUR' => [ConnectionType::Contour, 16],
    'KernelDensity = MS_KERNELDENSITY' => [ConnectionType::KernelDensity, 17],
    'FlatGeobuf = MS_FLATGEOBUF' => [ConnectionType::FlatGeobuf, 19],
]);

it('keeps PostGIS at 6, the e_conntype id Author stores (v0.0.7 compatibility)', function () {
    expect(ConnectionType::PostGIS->toMapScript())->toBe(6)
        ->and(ConnectionType::fromMapScript(6))->toBe(ConnectionType::PostGIS);
});

it('reads inline and tiled shapefile layers as Local', function (int $value) {
    expect(ConnectionType::fromMapScript($value))->toBe(ConnectionType::Local);
})->with(['MS_INLINE' => 0, 'MS_TILED_SHAPEFILE' => 2]);

it('throws ValueError for connection types without a case', function (int $value) {
    ConnectionType::fromMapScript($value);
})->throws(ValueError::class)->with(['MS_UNUSED_1' => 5, 'MS_GRATICULE' => 10, 'MS_RASTER' => 12, 'MS_IDW' => 18]);

it('throws ValueError for unknown mapscript value', function () {
    ConnectionType::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript connection type: 99');

it('can be created from a string value', function (string $value, ConnectionType $expected) {
    expect(ConnectionType::from($value))->toBe($expected);
})->with([
    ['local', ConnectionType::Local],
    ['ogr', ConnectionType::OGR],
    ['postgis', ConnectionType::PostGIS],
    ['wms', ConnectionType::WMS],
    ['wfs', ConnectionType::WFS],
    ['flatgeobuf', ConnectionType::FlatGeobuf],
]);

it('tryFrom returns null for unknown string values', function () {
    expect(ConnectionType::tryFrom('mongodb'))->toBeNull();
});

it('maps every case to a distinct MapScript value', function () {
    $ids = array_map(fn (ConnectionType $t) => $t->toMapScript(), ConnectionType::cases());

    expect(array_unique($ids))->toHaveCount(count(ConnectionType::cases()));
});

it('every case has a non-empty string value', function (ConnectionType $type) {
    expect($type->value)->not->toBe('');
})->with(ConnectionType::cases());
