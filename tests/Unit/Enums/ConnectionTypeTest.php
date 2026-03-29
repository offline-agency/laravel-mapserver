<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\ConnectionType;

it('has the correct number of cases', function () {
    expect(ConnectionType::cases())->toHaveCount(12);
});

it('converts to mapscript int and back', function (ConnectionType $type, int $expected) {
    expect($type->toMapScript())->toBe($expected);
    expect(ConnectionType::fromMapScript($expected))->toBe($type);
})->with([
    [ConnectionType::Local, 0],
    [ConnectionType::SDE, 1],
    [ConnectionType::OGR, 2],
    [ConnectionType::WMS, 3],
    [ConnectionType::OracleSpatial, 4],
    [ConnectionType::WFS, 5],
    [ConnectionType::PostGIS, 6],
    [ConnectionType::Plugin, 7],
    [ConnectionType::Union, 8],
    [ConnectionType::Contour, 9],
    [ConnectionType::KernelDensity, 10],
    [ConnectionType::FlatGeobuf, 11],
]);

it('throws ValueError for unknown mapscript value', function () {
    ConnectionType::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript connection type: 99');
