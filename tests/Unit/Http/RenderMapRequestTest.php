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
