<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Enums\MapUnit;
use OfflineAgency\LaravelMapserver\Http\Resources\MapResource;

it('serialises a MapInfo to its array representation', function () {
    $info = new MapInfo(
        name: 'demo',
        width: 800,
        height: 600,
        extent: new BoundingBox(0.0, 0.0, 1.0, 1.0),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 3,
    );

    $payload = (new MapResource($info))->toArray(Request::create('/'));

    expect($payload)->toBe($info->toArray())
        ->and($payload['name'])->toBe('demo')
        ->and($payload['layerCount'])->toBe(3);
});

it('preserves units across every MapUnit case', function (MapUnit $unit) {
    $info = new MapInfo(
        name: 'u',
        width: 1,
        height: 1,
        extent: new BoundingBox(0, 0, 1, 1),
        projection: null,
        units: $unit,
        imageType: 'png',
        layerCount: 0,
    );

    expect((new MapResource($info))->toArray(Request::create('/'))['units'])
        ->toBe($unit->value);
})->with([
    MapUnit::Inches, MapUnit::Feet, MapUnit::Miles, MapUnit::Meters,
    MapUnit::Kilometers, MapUnit::DD, MapUnit::Pixels, MapUnit::Percentages, MapUnit::NauticalMiles,
]);

it('forwards the extent array verbatim', function () {
    $info = new MapInfo(
        name: 'x',
        width: 1, height: 1,
        extent: new BoundingBox(1.0, 2.0, 3.0, 4.0),
        projection: null,
        units: MapUnit::Meters,
        imageType: 'png',
        layerCount: 0,
    );

    expect((new MapResource($info))->toArray(Request::create('/'))['extent'])
        ->toBe([1.0, 2.0, 3.0, 4.0]);
});
