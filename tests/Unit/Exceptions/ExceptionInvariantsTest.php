<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\IntrospectionException;
use OfflineAgency\LaravelMapserver\Exceptions\InvalidProjectionException;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileInvalidException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\MapServerException;
use OfflineAgency\LaravelMapserver\Exceptions\OgcRequestException;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;

const LEAF_EXCEPTIONS = [
    ExtensionNotLoadedException::class,
    IntrospectionException::class,
    InvalidProjectionException::class,
    LayerNotFoundException::class,
    MapFileInvalidException::class,
    MapFileNotFoundException::class,
    OgcRequestException::class,
    RenderException::class,
];

it('every leaf exception is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(LEAF_EXCEPTIONS);

it('every leaf exception extends MapServerException', function (string $class) {
    expect((new ReflectionClass($class))->isSubclassOf(MapServerException::class))->toBeTrue();
})->with(LEAF_EXCEPTIONS);

it('MapServerException itself is not final (base class)', function () {
    expect((new ReflectionClass(MapServerException::class))->isFinal())->toBeFalse();
});

it('every leaf exception lives in the Exceptions namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Exceptions');
})->with(LEAF_EXCEPTIONS);

it('every leaf exception exposes at least one named constructor (static factory)', function (string $class) {
    $statics = array_filter(
        (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_STATIC | ReflectionMethod::IS_PUBLIC),
        fn ($m) => $m->isStatic() && $m->isPublic() && ! str_starts_with($m->getName(), '__'),
    );

    expect($statics)->not->toBeEmpty();
})->with(LEAF_EXCEPTIONS);
