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
