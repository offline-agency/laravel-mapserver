<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;
use OfflineAgency\LaravelMapserver\Http\Resources\LayerResource;

it('serialises a LayerInfo to its array representation', function () {
    $layer = new LayerInfo(
        name: 'roads',
        type: LayerType::Line,
        status: Status::On,
        index: 0,
    );

    $payload = (new LayerResource($layer))->toArray(Request::create('/'));

    expect($payload)->toBe($layer->toArray())
        ->and($payload['name'])->toBe('roads')
        ->and($payload['type'])->toBe('line')
        ->and($payload['status'])->toBe('on');
});

it('exposes every LayerType in the serialised payload', function (LayerType $type) {
    $layer = new LayerInfo(name: 'x', type: $type, status: Status::On, index: 0);

    expect((new LayerResource($layer))->toArray(Request::create('/'))['type'])
        ->toBe($type->value);
})->with([
    LayerType::Point,
    LayerType::Line,
    LayerType::Polygon,
    LayerType::Raster,
    LayerType::Annotation,
    LayerType::Query,
    LayerType::Circle,
    LayerType::TileIndex,
    LayerType::Chart,
]);

it('exposes every Status in the serialised payload', function (Status $status) {
    $layer = new LayerInfo(name: 'x', type: LayerType::Point, status: $status, index: 0);

    expect((new LayerResource($layer))->toArray(Request::create('/'))['status'])
        ->toBe($status->value);
})->with([Status::On, Status::Off, Status::Default]);

it('preserves the layer index from the LayerInfo source', function () {
    $layer = new LayerInfo(name: 'x', type: LayerType::Point, status: Status::On, index: 42);

    expect((new LayerResource($layer))->toArray(Request::create('/'))['index'])->toBe(42);
});
