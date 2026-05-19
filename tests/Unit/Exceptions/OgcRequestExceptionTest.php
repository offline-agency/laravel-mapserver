<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Exceptions\MapServerException;
use OfflineAgency\LaravelMapserver\Exceptions\OgcRequestException;

it('extends MapServerException', function () {
    expect(OgcRequestException::invalidParameter('BBOX', 'malformed'))
        ->toBeInstanceOf(MapServerException::class);
});

it('builds invalidParameter messages', function () {
    $e = OgcRequestException::invalidParameter('BBOX', 'malformed');

    expect($e->getMessage())
        ->toContain('BBOX')
        ->toContain('malformed');
});

it('builds unsupportedService messages', function () {
    $e = OgcRequestException::unsupportedService('WCS');

    expect($e->getMessage())->toContain('WCS');
});

it('embeds the parameter name and reason in the message', function () {
    $e = OgcRequestException::invalidParameter('VERSION', 'must be 1.3.0');

    expect($e->getMessage())
        ->toContain("'VERSION'")
        ->toContain('must be 1.3.0');
});

it('is throwable as a runtime exception', function () {
    expect(fn () => throw OgcRequestException::invalidParameter('LAYERS', 'empty'))
        ->toThrow(RuntimeException::class);
});

it('reports each parameter independently for invalidParameter', function (string $param, string $reason) {
    $e = OgcRequestException::invalidParameter($param, $reason);

    expect($e->getMessage())->toContain($param)->toContain($reason);
})->with([
    ['SERVICE', 'missing'],
    ['REQUEST', 'unknown'],
    ['VERSION', 'unsupported'],
    ['BBOX', 'malformed'],
    ['SRS', 'invalid EPSG'],
]);
