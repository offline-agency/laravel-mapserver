<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\MapUnit;

it('can be constructed with all fields', function () {
    $info = new MapInfo(
        name: 'test_map',
        width: 800,
        height: 600,
        extent: new BoundingBox(-180, -90, 180, 90),
        projection: new Projection('EPSG:4326'),
        units: MapUnit::DD,
        imageType: 'png',
        layerCount: 3,
    );

    expect($info->name)->toBe('test_map')
        ->and($info->width)->toBe(800)
        ->and($info->height)->toBe(600)
        ->and($info->projection?->definition)->toBe('EPSG:4326')
        ->and($info->units)->toBe(MapUnit::DD)
        ->and($info->imageType)->toBe('png')
        ->and($info->layerCount)->toBe(3);
});

it('can be constructed with null projection', function () {
    $info = new MapInfo(
        name: 'test_map',
        width: 800,
        height: 600,
        extent: new BoundingBox(-180, -90, 180, 90),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 0,
    );

    expect($info->projection)->toBeNull();
});

it('converts to array', function () {
    $info = new MapInfo(
        name: 'test_map',
        width: 800,
        height: 600,
        extent: new BoundingBox(-180, -90, 180, 90),
        projection: new Projection('EPSG:4326'),
        units: MapUnit::DD,
        imageType: 'png',
        layerCount: 2,
    );

    $array = $info->toArray();

    expect($array)->toHaveKeys(['name', 'width', 'height', 'extent', 'projection', 'units', 'imageType', 'layerCount'])
        ->and($array['name'])->toBe('test_map')
        ->and($array['projection'])->toBe('EPSG:4326')
        ->and($array['units'])->toBe('dd')
        ->and($array['extent'])->toBe([-180.0, -90.0, 180.0, 90.0]);
});

it('converts to array with null projection', function () {
    $info = new MapInfo(
        name: 'test',
        width: 100,
        height: 100,
        extent: new BoundingBox(0, 0, 1, 1),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'jpeg',
        layerCount: 0,
    );

    expect($info->toArray()['projection'])->toBeNull();
});

it('serialises the extent as a four-tuple of floats', function () {
    $info = new MapInfo(
        name: 'extent-check',
        width: 256,
        height: 256,
        extent: new BoundingBox(1.5, 2.5, 3.5, 4.5),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 1,
    );

    expect($info->toArray()['extent'])->toBe([1.5, 2.5, 3.5, 4.5]);
});

it('round-trips arbitrary image types through toArray', function (string $imageType) {
    $info = new MapInfo(
        name: 'fmt',
        width: 10,
        height: 10,
        extent: new BoundingBox(0, 0, 1, 1),
        projection: null,
        units: MapUnit::Meters,
        imageType: $imageType,
        layerCount: 0,
    );

    expect($info->toArray()['imageType'])->toBe($imageType);
})->with(['png', 'jpeg', 'png8', 'svg', 'pdf']);

it('exposes only the documented keys', function () {
    $info = new MapInfo(
        name: 'x',
        width: 1,
        height: 1,
        extent: new BoundingBox(0, 0, 1, 1),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 0,
    );

    expect(array_keys($info->toArray()))
        ->toBe(['name', 'width', 'height', 'extent', 'projection', 'units', 'imageType', 'layerCount']);
});

it('preserves zero dimensions and zero layer count', function () {
    $info = new MapInfo(
        name: 'empty',
        width: 0,
        height: 0,
        extent: new BoundingBox(0, 0, 0, 0),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 0,
    );

    $array = $info->toArray();

    expect($array['width'])->toBe(0)
        ->and($array['height'])->toBe(0)
        ->and($array['layerCount'])->toBe(0);
});

it('serialises the projection field via Projection::definition', function () {
    $info = new MapInfo(
        name: 'p',
        width: 1, height: 1,
        extent: new BoundingBox(0, 0, 1, 1),
        projection: new Projection('+proj=merc +datum=WGS84'),
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 0,
    );

    expect($info->toArray()['projection'])->toBe('+proj=merc +datum=WGS84');
});
