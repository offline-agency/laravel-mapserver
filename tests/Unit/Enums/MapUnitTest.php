<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\MapUnit;

it('has the correct number of cases', function () {
    expect(MapUnit::cases())->toHaveCount(9);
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
    [MapUnit::Percentages, 7],
    [MapUnit::NauticalMiles, 8],
]);

it('throws ValueError for unknown mapscript value', function () {
    MapUnit::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript map unit: 99');

it('can be created from a string value', function (string $value, MapUnit $expected) {
    expect(MapUnit::from($value))->toBe($expected);
})->with([
    ['inches', MapUnit::Inches],
    ['feet', MapUnit::Feet],
    ['miles', MapUnit::Miles],
    ['meters', MapUnit::Meters],
    ['kilometers', MapUnit::Kilometers],
    ['dd', MapUnit::DD],
    ['pixels', MapUnit::Pixels],
    ['percentages', MapUnit::Percentages],
    ['nauticalmiles', MapUnit::NauticalMiles],
]);

it('tryFrom returns null for unknown string values', function () {
    expect(MapUnit::tryFrom('parsecs'))->toBeNull();
});

it('mapscript IDs are contiguous integers starting at 0', function () {
    $ids = array_map(fn (MapUnit $u) => $u->toMapScript(), MapUnit::cases());
    sort($ids);

    expect($ids)->toBe(range(0, count(MapUnit::cases()) - 1));
});

it('every case has a non-empty string value', function (MapUnit $unit) {
    expect($unit->value)->not->toBe('');
})->with(MapUnit::cases());
