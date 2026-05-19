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

it('omits the bbox key when no extent is provided', function () {
    $fc = new FeatureCollection(
        features: [],
        projection: new Projection('EPSG:4326'),
        totalCount: 0,
    );

    expect($fc->toGeoJson())->not->toHaveKey('bbox');
});

it('omits the crs key when no projection is provided', function () {
    $fc = new FeatureCollection(
        features: [],
        extent: new BoundingBox(0.0, 0.0, 1.0, 1.0),
        totalCount: 0,
    );

    expect($fc->toGeoJson())->not->toHaveKey('crs');
});

it('preserves the feature ordering in the GeoJSON payload', function () {
    $fc = new FeatureCollection(
        features: [
            ['type' => 'Feature', 'properties' => ['id' => 1], 'geometry' => null],
            ['type' => 'Feature', 'properties' => ['id' => 2], 'geometry' => null],
            ['type' => 'Feature', 'properties' => ['id' => 3], 'geometry' => null],
        ],
        totalCount: 3,
    );

    $payload = $fc->toGeoJson();
    expect($payload['features'])->toHaveCount(3)
        ->and($payload['features'][0]['properties']['id'])->toBe(1)
        ->and($payload['features'][2]['properties']['id'])->toBe(3);
});

it('serialises a JSON body whose top-level keys match the payload', function () {
    $fc = new FeatureCollection(
        features: [['type' => 'Feature', 'properties' => [], 'geometry' => null]],
        extent: new BoundingBox(0.0, 0.0, 1.0, 1.0),
        projection: new Projection('EPSG:3857'),
        totalCount: 1,
    );

    $body = (string) $fc->toResponse()->getContent();
    $decoded = json_decode($body, true);

    expect($decoded)
        ->toHaveKeys(array_keys($fc->toGeoJson()))
        ->and($decoded['type'])->toBe('FeatureCollection')
        ->and($decoded['totalFeatures'])->toBe(1)
        ->and($decoded['crs']['properties']['name'])->toBe('EPSG:3857');
});

it('reports totalCount distinct from the number of returned features', function () {
    $fc = new FeatureCollection(
        features: [['type' => 'Feature', 'properties' => [], 'geometry' => null]],
        totalCount: 1234,
    );

    expect($fc->toGeoJson()['totalFeatures'])->toBe(1234)
        ->and($fc->toGeoJson()['features'])->toHaveCount(1);
});
