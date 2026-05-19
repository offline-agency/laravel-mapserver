<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use OfflineAgency\LaravelMapserver\Http\Requests\RenderMapRequest;

it('passes for valid render parameters', function () {
    $rules = (new RenderMapRequest)->rules();

    $validator = Validator::make([
        'width' => 800,
        'height' => 600,
        'bbox' => '-180,-90,180,90',
        'format' => 'png',
        'srs' => 'EPSG:4326',
        'layers' => 'roads,buildings',
    ], $rules);

    expect($validator->passes())->toBeTrue();
});

it('rejects oversized dimensions', function () {
    $validator = Validator::make(
        ['width' => 99999, 'height' => 600],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('width'))->toBeTrue();
});

it('rejects malformed bbox', function () {
    $validator = Validator::make(
        ['bbox' => 'not,a,bbox'],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue();
});

it('rejects unsupported format', function () {
    $validator = Validator::make(
        ['format' => 'bmp'],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue();
});

it('parses layers and bbox helpers', function () {
    $request = RenderMapRequest::create('/render', 'GET', [
        'layers' => 'roads, buildings ',
        'bbox' => '0,0,10,10',
    ]);

    expect($request->layerNames())->toBe(['roads', 'buildings'])
        ->and($request->bbox())->toBe([0.0, 0.0, 10.0, 10.0]);
});

it('authorizes any caller', function () {
    expect((new RenderMapRequest)->authorize())->toBeTrue();
});

it('passes when no parameters are provided (all sometimes)', function () {
    $validator = Validator::make([], (new RenderMapRequest)->rules());

    expect($validator->passes())->toBeTrue();
});

it('rejects a width below the minimum', function () {
    $validator = Validator::make(
        ['width' => 0],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('width'))->toBeTrue();
});

it('rejects a height above the maximum', function () {
    $validator = Validator::make(
        ['height' => 4097],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('height'))->toBeTrue();
});

it('accepts a bbox with floating point coordinates', function () {
    $validator = Validator::make(
        ['bbox' => '-12.5,-7.25,180.0,90.999'],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('rejects an SRS without an EPSG: prefix', function () {
    $validator = Validator::make(
        ['srs' => '4326'],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('srs'))->toBeTrue();
});

it('returns null bbox helper when no bbox is supplied', function () {
    $request = RenderMapRequest::create('/render', 'GET');

    expect($request->bbox())->toBeNull();
});

it('returns an empty layer list when no layers param is supplied', function () {
    $request = RenderMapRequest::create('/render', 'GET');

    expect($request->layerNames())->toBe([]);
});

it('discards empty segments when parsing layers', function () {
    $request = RenderMapRequest::create('/render', 'GET', ['layers' => 'roads,,, buildings, ']);

    expect($request->layerNames())->toBe(['roads', 'buildings']);
});

it('accepts all supported formats', function (string $format) {
    $validator = Validator::make(
        ['format' => $format],
        (new RenderMapRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
})->with(['png', 'jpeg', 'svg', 'geotiff']);

it('accepts the minimum width/height of 1', function () {
    $validator = Validator::make(['width' => 1, 'height' => 1], (new RenderMapRequest)->rules());

    expect($validator->passes())->toBeTrue();
});

it('accepts the maximum width/height of 4096', function () {
    $validator = Validator::make(['width' => 4096, 'height' => 4096], (new RenderMapRequest)->rules());

    expect($validator->passes())->toBeTrue();
});

it('accepts EPSG codes from any namespace (case-insensitive)', function (string $srs) {
    $validator = Validator::make(['srs' => $srs], (new RenderMapRequest)->rules());

    expect($validator->passes())->toBeTrue();
})->with(['EPSG:4326', 'epsg:3857', 'Epsg:25832']);

it('rules() returns the documented field set', function () {
    expect(array_keys((new RenderMapRequest)->rules()))
        ->toBe(['width', 'height', 'bbox', 'format', 'srs', 'layers']);
});

it('layerNames() trims whitespace from each segment', function () {
    $request = RenderMapRequest::create('/render', 'GET', ['layers' => '  a  ,  b  ,  c  ']);

    expect($request->layerNames())->toBe(['a', 'b', 'c']);
});

it('bbox() returns null when no bbox is supplied even with other params', function () {
    $request = RenderMapRequest::create('/render', 'GET', ['layers' => 'roads']);

    expect($request->bbox())->toBeNull();
});

it('bbox() handles negative coordinates correctly', function () {
    $request = RenderMapRequest::create('/render', 'GET', ['bbox' => '-180,-90,180,90']);

    expect($request->bbox())->toBe([-180.0, -90.0, 180.0, 90.0]);
});
