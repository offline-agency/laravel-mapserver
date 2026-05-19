<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\FeatureCollection;
use OfflineAgency\LaravelMapserver\Data\Projection;

it('serializes empty collections as GeoJSON', function () {
    $fc = new FeatureCollection(features: [], totalCount: 0);

    expect($fc->toGeoJson())->toBe([
        'type' => 'FeatureCollection',
        'features' => [],
        'totalFeatures' => 0,
    ]);
});

it('includes bbox and crs when extent and projection are provided', function () {
    $fc = new FeatureCollection(
        features: [['type' => 'Feature', 'properties' => [], 'geometry' => null]],
        extent: new BoundingBox(0.0, 0.0, 1.0, 1.0),
        projection: new Projection('EPSG:4326'),
        totalCount: 1,
    );

    $payload = $fc->toGeoJson();

    expect($payload['bbox'])->toBe([0.0, 0.0, 1.0, 1.0])
        ->and($payload['crs'])->toBe([
            'type' => 'name',
            'properties' => ['name' => 'EPSG:4326'],
        ])
        ->and($payload['totalFeatures'])->toBe(1);
});

it('returns a JSON response', function () {
    $fc = new FeatureCollection(features: [], totalCount: 0);
    $response = $fc->toResponse();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('application/json');
});
