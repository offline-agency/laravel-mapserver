<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\InvalidProjectionException;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileParseException;
use OfflineAgency\LaravelMapserver\Exceptions\MapServerException;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;

it('has MapServerException extending RuntimeException', function () {
    expect(new MapServerException)->toBeInstanceOf(RuntimeException::class);
});

it('has all exceptions extending MapServerException', function (string $class) {
    $instance = new ReflectionClass($class);

    expect($instance->isSubclassOf(MapServerException::class))->toBeTrue();
})->with([
    ExtensionNotLoadedException::class,
    MapFileNotFoundException::class,
    MapFileParseException::class,
    LayerNotFoundException::class,
    RenderException::class,
    InvalidProjectionException::class,
]);

it('creates ExtensionNotLoadedException with message', function () {
    $e = ExtensionNotLoadedException::create();

    expect($e)->toBeInstanceOf(ExtensionNotLoadedException::class)
        ->and($e->getMessage())->toContain('php_mapscript');
});

it('creates MapFileNotFoundException with path', function () {
    $e = MapFileNotFoundException::forPath('/path/to/map.map');

    expect($e->getMessage())->toContain('/path/to/map.map');
});

it('creates MapFileParseException with file and error', function () {
    $e = MapFileParseException::forFile('/path/to/map.map', 'syntax error');

    expect($e->getMessage())->toContain('/path/to/map.map')
        ->and($e->getMessage())->toContain('syntax error');
});

it('creates LayerNotFoundException with name and map file', function () {
    $e = LayerNotFoundException::forName('roads', '/path/to/map.map');

    expect($e->getMessage())->toContain('roads')
        ->and($e->getMessage())->toContain('/path/to/map.map');
});

it('creates RenderException from mapscript error', function () {
    $e = RenderException::fromMapScript('draw() returned null');

    expect($e->getMessage())->toContain('draw() returned null');
});

it('creates InvalidProjectionException for definition', function () {
    $e = InvalidProjectionException::forDefinition('INVALID:0000');

    expect($e->getMessage())->toContain('INVALID:0000');
});

it('can catch all exceptions as MapServerException', function () {
    $exceptions = [
        ExtensionNotLoadedException::create(),
        MapFileNotFoundException::forPath('/test'),
        MapFileParseException::forFile('/test', 'error'),
        LayerNotFoundException::forName('test', '/test'),
        RenderException::fromMapScript('error'),
        InvalidProjectionException::forDefinition('bad'),
    ];

    foreach ($exceptions as $exception) {
        expect($exception)->toBeInstanceOf(MapServerException::class);
    }
});
