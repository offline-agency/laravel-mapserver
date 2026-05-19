<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;

it('creates an OWSRequest from GET parameters', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '1.3.0',
    ]);

    $factory = new OgcRequestFactory;
    $owsRequest = $factory->fromHttpRequest($request);

    expect($owsRequest)->toBeObject();
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('handles POST request with body content', function () {
    $xmlBody = '<wfs:GetFeature service="WFS" version="2.0.0"></wfs:GetFeature>';
    $request = Request::create('/wfs', 'POST', [], [], [], [], $xmlBody);

    $factory = new OgcRequestFactory;
    $owsRequest = $factory->fromHttpRequest($request);

    expect($owsRequest)->toBeObject()
        ->and($owsRequest->postrequest)->toBe($xmlBody) // @phpstan-ignore-line
        ->and($owsRequest->type)->toBe(1); // @phpstan-ignore-line (MS_POST_REQUEST)
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('is a final class with a fromHttpRequest method', function () {
    $reflection = new ReflectionClass(OgcRequestFactory::class);

    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->hasMethod('fromHttpRequest'))->toBeTrue();

    $method = $reflection->getMethod('fromHttpRequest');
    expect($method->isPublic())->toBeTrue()
        ->and($method->getParameters())->toHaveCount(1)
        ->and((string) $method->getParameters()[0]->getType())->toBe(Request::class);
});

it('marks fromHttpRequest as NoDiscard', function () {
    $method = (new ReflectionClass(OgcRequestFactory::class))->getMethod('fromHttpRequest');

    $hasNoDiscard = false;
    foreach ($method->getAttributes() as $attr) {
        if ($attr->getName() === 'NoDiscard') {
            $hasNoDiscard = true;

            break;
        }
    }

    expect($hasNoDiscard)->toBeTrue();
});

it('skips non-string query parameters', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'LAYERS' => ['a', 'b'], // array value, should be skipped
    ]);

    $factory = new OgcRequestFactory;
    $owsRequest = $factory->fromHttpRequest($request);

    expect($owsRequest)->toBeObject();
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);
