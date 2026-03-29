<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\MapUnit;

it('has the correct number of cases', function () {
    expect(MapUnit::cases())->toHaveCount(8);
});

it('converts to mapscript int and back', function (MapUnit $unit, int $expected) {
    expect($unit->toMapScript())->toBe($expected);
    expect(MapUnit::fromMapScript($expected))->toBe($unit);
})->with([
    [MapUnit::Inches, 0],
    [MapUnit::Feet, 1],
    [MapUnit::Miles, 2],
    [MapUnit::Meters, 3],
    [MapUnit::Kilometers, 4],
    [MapUnit::DD, 5],
    [MapUnit::Pixels, 6],
    [MapUnit::NauticalMiles, 7],
]);

it('throws ValueError for unknown mapscript value', function () {
    MapUnit::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript map unit: 99');
