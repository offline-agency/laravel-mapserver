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
