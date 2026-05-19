<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\IntrospectionException;
use OfflineAgency\LaravelMapserver\Exceptions\InvalidProjectionException;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileInvalidException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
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
    MapFileInvalidException::class,
    LayerNotFoundException::class,
    RenderException::class,
    InvalidProjectionException::class,
    IntrospectionException::class,
]);

it('creates IntrospectionException from mapscript error', function () {
    $e = IntrospectionException::fromMapScript('cannot read metadata');

    expect($e)->toBeInstanceOf(IntrospectionException::class)
        ->and($e->getMessage())->toContain('cannot read metadata');
});

it('every exception extends RuntimeException via MapServerException', function (string $class) {
    expect(new ReflectionClass($class))->isSubclassOf(RuntimeException::class)->toBeTrue();
})->with([
    ExtensionNotLoadedException::class,
    MapFileNotFoundException::class,
    MapFileInvalidException::class,
    LayerNotFoundException::class,
    RenderException::class,
    InvalidProjectionException::class,
    IntrospectionException::class,
]);

it('LayerNotFoundException message follows a stable format', function () {
    expect(LayerNotFoundException::forName('roads', '/tmp/x.map')->getMessage())
        ->toBe("Layer 'roads' not found in map file '/tmp/x.map'");
});

it('MapFileNotFoundException message follows a stable format', function () {
    expect(MapFileNotFoundException::forPath('/tmp/missing.map')->getMessage())
        ->toBe('Map file not found at: /tmp/missing.map');
});

it('MapFileInvalidException quotes the path and surfaces the reason', function () {
    expect(MapFileInvalidException::forPath('/tmp/bad.map', 'parse error')->getMessage())
        ->toBe("Invalid map file '/tmp/bad.map': parse error");
});

it('InvalidProjectionException references the offending definition', function () {
    expect(InvalidProjectionException::forDefinition('bogus')->getMessage())
        ->toContain('bogus');
});

it('RenderException prefixes the underlying mapscript error', function () {
    expect(RenderException::fromMapScript('null returned')->getMessage())
        ->toStartWith('Map rendering failed:');
});

it('IntrospectionException prefixes the underlying mapscript error', function () {
    expect(IntrospectionException::fromMapScript('null returned')->getMessage())
        ->toStartWith('Map introspection failed:');
});

it('creates ExtensionNotLoadedException with message', function () {
    $e = ExtensionNotLoadedException::create();

    expect($e)->toBeInstanceOf(ExtensionNotLoadedException::class)
        ->and($e->getMessage())->toContain('php_mapscript');
});

it('creates MapFileNotFoundException with path', function () {
    $e = MapFileNotFoundException::forPath('/path/to/map.map');

    expect($e->getMessage())->toContain('/path/to/map.map');
});

it('creates MapFileInvalidException with path and reason', function () {
    $e = MapFileInvalidException::forPath('/path/to/map.map', 'syntax error');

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
        MapFileInvalidException::forPath('/test', 'error'),
        LayerNotFoundException::forName('test', '/test'),
        RenderException::fromMapScript('error'),
        InvalidProjectionException::forDefinition('bad'),
    ];

    foreach ($exceptions as $exception) {
        expect($exception)->toBeInstanceOf(MapServerException::class);
    }
});
