<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Support\RequestedResolution;

it('reads a numeric MAP_RESOLUTION', function (string $value, float $expected) {
    expect(RequestedResolution::fromRequest(Request::create('/wms', 'GET', ['MAP_RESOLUTION' => $value])))->toBe($expected);
})->with([['72', 72.0], ['200', 200.0], ['400.5', 400.5], ['1200', 1200.0], ['36', 36.0]]);

it('ignores anything that is not a sane resolution', function (mixed $value) {
    expect(RequestedResolution::fromRequest(Request::create('/wms', 'GET', ['MAP_RESOLUTION' => $value])))->toBeNull();
})->with(['', 'abc', '0', '-200', '35', '1201', '99999999', 'NaN', 'INF', '1e9', '200; DROP']);

it('ignores an array value', function () {
    expect(RequestedResolution::fromRequest(Request::create('/wms', 'GET', ['MAP_RESOLUTION' => ['200']])))->toBeNull();
});

it('is null when the parameter is absent, and is the only vendor parameter it reads', function () {
    expect(RequestedResolution::fromRequest(Request::create('/wms', 'GET', ['DPI' => '200', 'RESOLUTION' => '200'])))->toBeNull();
});
