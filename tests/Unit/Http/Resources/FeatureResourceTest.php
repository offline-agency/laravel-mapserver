<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Http\Resources\FeatureResource;

it('wraps a complete GeoJSON Feature payload', function () {
    $feature = [
        'type' => 'Feature',
        'id' => 7,
        'properties' => ['name' => 'Roma'],
        'geometry' => ['type' => 'Point', 'coordinates' => [12.5, 41.9]],
    ];

    $payload = (new FeatureResource($feature))->toArray(Request::create('/'));

    expect($payload)->toBe([
        'type' => 'Feature',
        'properties' => ['name' => 'Roma'],
        'geometry' => ['type' => 'Point', 'coordinates' => [12.5, 41.9]],
        'id' => 7,
    ]);
});

it('defaults missing fields and omits the id when absent', function () {
    $payload = (new FeatureResource([]))->toArray(Request::create('/'));

    expect($payload)->toBe([
        'type' => 'Feature',
        'properties' => [],
        'geometry' => null,
    ])->and($payload)->not->toHaveKey('id');
});

it('preserves null geometry explicitly', function () {
    $payload = (new FeatureResource(['geometry' => null, 'properties' => ['k' => 'v']]))
        ->toArray(Request::create('/'));

    expect($payload['geometry'])->toBeNull()
        ->and($payload['properties'])->toBe(['k' => 'v']);
});

it('preserves a string id verbatim', function () {
    $payload = (new FeatureResource(['id' => 'abc-123']))->toArray(Request::create('/'));

    expect($payload['id'])->toBe('abc-123');
});

it('preserves an integer id verbatim', function () {
    $payload = (new FeatureResource(['id' => 7]))->toArray(Request::create('/'));

    expect($payload['id'])->toBe(7);
});

it('preserves complex geometry payloads verbatim', function () {
    $geom = [
        'type' => 'Polygon',
        'coordinates' => [[[0, 0], [1, 0], [1, 1], [0, 0]]],
    ];

    $payload = (new FeatureResource(['geometry' => $geom]))->toArray(Request::create('/'));

    expect($payload['geometry'])->toBe($geom);
});

it('always sets type to Feature even if input is missing it', function () {
    $payload = (new FeatureResource(['properties' => ['k' => 'v']]))
        ->toArray(Request::create('/'));

    expect($payload['type'])->toBe('Feature');
});

it('preserves an explicit non-default type value', function () {
    $payload = (new FeatureResource(['type' => 'CustomFeature']))->toArray(Request::create('/'));

    expect($payload['type'])->toBe('CustomFeature');
});
