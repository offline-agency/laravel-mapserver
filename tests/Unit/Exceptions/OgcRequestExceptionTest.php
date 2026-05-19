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

it('invalidParameter message format is stable', function () {
    expect(OgcRequestException::invalidParameter('LAYERS', 'empty')->getMessage())
        ->toBe("Invalid OGC parameter 'LAYERS': empty");
});

it('unsupportedService message format is stable', function () {
    expect(OgcRequestException::unsupportedService('WCS')->getMessage())
        ->toBe("Unsupported OGC service: 'WCS'");
});

it('produces independent exception instances per call', function () {
    $first = OgcRequestException::invalidParameter('X', 'a');
    $second = OgcRequestException::invalidParameter('X', 'a');

    expect($first)->not->toBe($second)
        ->and($first->getMessage())->toBe($second->getMessage());
});

it('preserves whitespace and punctuation in parameter names and reasons', function () {
    $e = OgcRequestException::invalidParameter('CRS:84', "couldn't parse");

    expect($e->getMessage())
        ->toContain('CRS:84')
        ->toContain("couldn't parse");
});

it('factories return concrete OgcRequestException, not the base class', function () {
    $a = OgcRequestException::invalidParameter('X', 'y');
    $b = OgcRequestException::unsupportedService('WCS');

    expect(get_class($a))->toBe(OgcRequestException::class)
        ->and(get_class($b))->toBe(OgcRequestException::class);
});
