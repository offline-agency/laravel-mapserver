<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\LayerType;

it('has the correct number of cases', function () {
    expect(LayerType::cases())->toHaveCount(9);
});

it('can be created from string value', function (string $value, LayerType $expected) {
    expect(LayerType::from($value))->toBe($expected);
})->with([
    ['point', LayerType::Point],
    ['line', LayerType::Line],
    ['polygon', LayerType::Polygon],
    ['raster', LayerType::Raster],
    ['annotation', LayerType::Annotation],
    ['query', LayerType::Query],
    ['circle', LayerType::Circle],
    ['tileindex', LayerType::TileIndex],
    ['chart', LayerType::Chart],
]);

it('converts to mapscript int and back', function (LayerType $type, int $expected) {
    expect($type->toMapScript())->toBe($expected);
    expect(LayerType::fromMapScript($expected))->toBe($type);
})->with([
    [LayerType::Point, 0],
    [LayerType::Line, 1],
    [LayerType::Polygon, 2],
    [LayerType::Raster, 3],
    [LayerType::Annotation, 4],
    [LayerType::Query, 5],
    [LayerType::Circle, 6],
    [LayerType::TileIndex, 7],
    [LayerType::Chart, 8],
]);

it('throws ValueError for unknown mapscript value', function () {
    LayerType::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript layer type: 99');

it('tryFrom returns null for unknown string values', function () {
    expect(LayerType::tryFrom('mesh'))->toBeNull()
        ->and(LayerType::tryFrom(''))->toBeNull();
});

it('every case has a non-empty string value', function (LayerType $type) {
    expect($type->value)->not->toBe('');
})->with(LayerType::cases());

it('mapscript IDs are contiguous integers starting at 0', function () {
    $ids = array_map(fn (LayerType $t) => $t->toMapScript(), LayerType::cases());

    expect($ids)->toBe(range(0, count(LayerType::cases()) - 1));
});
