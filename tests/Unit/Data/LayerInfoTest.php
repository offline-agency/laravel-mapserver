<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;

it('can be constructed with required fields', function () {
    $layer = new LayerInfo(
        name: 'roads',
        type: LayerType::Line,
        status: Status::On,
        index: 0,
    );

    expect($layer->name)->toBe('roads')
        ->and($layer->type)->toBe(LayerType::Line)
        ->and($layer->status)->toBe(Status::On)
        ->and($layer->index)->toBe(0)
        ->and($layer->connectionType)->toBeNull()
        ->and($layer->connection)->toBeNull()
        ->and($layer->data)->toBeNull()
        ->and($layer->extent)->toBeNull()
        ->and($layer->projection)->toBeNull();
});

it('can be constructed with all fields', function () {
    $bbox = new BoundingBox(minX: 0.0, minY: 0.0, maxX: 100.0, maxY: 100.0);
    $proj = new Projection('EPSG:4326');

    $layer = new LayerInfo(
        name: 'parcels',
        type: LayerType::Polygon,
        status: Status::Default,
        index: 2,
        connectionType: ConnectionType::PostGIS,
        connection: 'host=localhost dbname=gis',
        data: 'geom from parcels',
        extent: $bbox,
        projection: $proj,
    );

    expect($layer->connectionType)->toBe(ConnectionType::PostGIS)
        ->and($layer->connection)->toBe('host=localhost dbname=gis')
        ->and($layer->data)->toBe('geom from parcels')
        ->and($layer->extent)->toBe($bbox)
        ->and($layer->projection)->toBe($proj);
});

it('serialises to a fully shaped array', function () {
    $bbox = new BoundingBox(0.0, 0.0, 10.0, 10.0);
    $proj = new Projection('EPSG:3857');

    $layer = new LayerInfo(
        name: 'rivers',
        type: LayerType::Line,
        status: Status::On,
        index: 5,
        connectionType: ConnectionType::OGR,
        connection: '/data/rivers.shp',
        data: 'rivers',
        extent: $bbox,
        projection: $proj,
        opacity: 80,
        minScaleDenom: 1.5,
        maxScaleDenom: 1000.0,
        numClasses: 2,
        metadata: ['wms_title' => 'Rivers'],
    );

    expect($layer->toArray())->toBe([
        'name' => 'rivers',
        'type' => 'line',
        'status' => 'on',
        'index' => 5,
        'connectionType' => 'ogr',
        'connection' => '/data/rivers.shp',
        'data' => 'rivers',
        'extent' => [0.0, 0.0, 10.0, 10.0],
        'projection' => 'EPSG:3857',
        'opacity' => 80,
        'minScaleDenom' => 1.5,
        'maxScaleDenom' => 1000.0,
        'numClasses' => 2,
        'metadata' => ['wms_title' => 'Rivers'],
    ]);
});

it('serialises nullable fields as null when omitted', function () {
    $array = (new LayerInfo(
        name: 'empty',
        type: LayerType::Point,
        status: Status::Off,
        index: 0,
    ))->toArray();

    expect($array['extent'])->toBeNull()
        ->and($array['projection'])->toBeNull()
        ->and($array['connectionType'])->toBeNull()
        ->and($array['opacity'])->toBeNull()
        ->and($array['numClasses'])->toBe(0)
        ->and($array['metadata'])->toBe([]);
});

it('exposes only the documented keys', function () {
    $array = (new LayerInfo(name: 'x', type: LayerType::Point, status: Status::On, index: 0))->toArray();

    expect(array_keys($array))->toBe([
        'name', 'type', 'status', 'index',
        'connectionType', 'connection', 'data',
        'extent', 'projection',
        'opacity', 'minScaleDenom', 'maxScaleDenom',
        'numClasses', 'metadata',
    ]);
});

it('preserves a metadata array verbatim', function () {
    $metadata = [
        'wms_title' => 'Roads',
        'wms_srs' => 'EPSG:4326',
        'ows_extent' => '-180 -90 180 90',
    ];

    $layer = new LayerInfo(
        name: 'x',
        type: LayerType::Line,
        status: Status::On,
        index: 0,
        metadata: $metadata,
    );

    expect($layer->toArray()['metadata'])->toBe($metadata);
});

it('preserves opacity bounds 0 and 100', function () {
    $low = new LayerInfo(name: 'a', type: LayerType::Point, status: Status::On, index: 0, opacity: 0);
    $high = new LayerInfo(name: 'b', type: LayerType::Point, status: Status::On, index: 1, opacity: 100);

    expect($low->toArray()['opacity'])->toBe(0)
        ->and($high->toArray()['opacity'])->toBe(100);
});

it('preserves scale denominators on both ends of a range', function () {
    $layer = new LayerInfo(
        name: 'x',
        type: LayerType::Line,
        status: Status::On,
        index: 0,
        minScaleDenom: 100.0,
        maxScaleDenom: 1_000_000.0,
    );

    expect($layer->toArray()['minScaleDenom'])->toBe(100.0)
        ->and($layer->toArray()['maxScaleDenom'])->toBe(1_000_000.0);
});

it('round-trips every LayerType through toArray', function (LayerType $type) {
    $layer = new LayerInfo(name: 'x', type: $type, status: Status::On, index: 0);

    expect($layer->toArray()['type'])->toBe($type->value);
})->with(LayerType::cases());

it('round-trips every Status through toArray', function (Status $status) {
    $layer = new LayerInfo(name: 'x', type: LayerType::Point, status: $status, index: 0);

    expect($layer->toArray()['status'])->toBe($status->value);
})->with(Status::cases());

it('round-trips every ConnectionType through toArray', function (ConnectionType $ct) {
    $layer = new LayerInfo(
        name: 'x',
        type: LayerType::Point,
        status: Status::On,
        index: 0,
        connectionType: $ct,
    );

    expect($layer->toArray()['connectionType'])->toBe($ct->value);
})->with(ConnectionType::cases());

it('preserves a large positive index', function () {
    $layer = new LayerInfo(name: 'x', type: LayerType::Point, status: Status::On, index: 2_000_000_000);

    expect($layer->toArray()['index'])->toBe(2_000_000_000);
});
