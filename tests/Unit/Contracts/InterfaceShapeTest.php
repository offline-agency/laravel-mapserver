<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Contracts\OgcHandlerInterface;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

it('MapFileLoaderInterface exposes the documented contract surface', function () {
    $methods = collect((new ReflectionClass(MapFileLoaderInterface::class))->getMethods())
        ->map(fn ($m) => $m->getName())
        ->all();

    expect($methods)->toContain('load', 'isLoaded', 'getMapFilePath');
});

it('LayerManagerInterface exposes the documented contract surface', function () {
    $methods = collect((new ReflectionClass(LayerManagerInterface::class))->getMethods())
        ->map(fn ($m) => $m->getName())
        ->all();

    expect($methods)->toContain(
        'all', 'find', 'findOrFail',
        'enable', 'disable', 'toggle',
        'setFilter', 'setData', 'count',
    );
});

it('MapRendererInterface exposes the documented contract surface', function () {
    $methods = collect((new ReflectionClass(MapRendererInterface::class))->getMethods())
        ->map(fn ($m) => $m->getName())
        ->all();

    expect($methods)->toContain(
        'render', 'renderLayer', 'legend', 'scalebar', 'referenceMap',
        'getExtent', 'setExtent', 'setSize', 'setProjection', 'setOutputFormat',
    );
});

it('MapIntrospectorInterface exposes the documented contract surface', function () {
    $methods = collect((new ReflectionClass(MapIntrospectorInterface::class))->getMethods())
        ->map(fn ($m) => $m->getName())
        ->all();

    expect($methods)->toContain('info', 'metadata', 'outputFormats', 'classes');
});

it('OgcHandlerInterface exposes the documented contract surface', function () {
    $methods = collect((new ReflectionClass(OgcHandlerInterface::class))->getMethods())
        ->map(fn ($m) => $m->getName())
        ->all();

    expect($methods)->toContain('service', 'handleRequest');
});

it('LayerManager implements LayerManagerInterface', function () {
    expect(is_a(LayerManager::class, LayerManagerInterface::class, true))->toBeTrue();
});

it('MapRenderer implements MapRendererInterface', function () {
    expect(is_a(MapRenderer::class, MapRendererInterface::class, true))->toBeTrue();
});

it('MapFileLoader implements MapFileLoaderInterface', function () {
    expect(is_a(MapFileLoader::class, MapFileLoaderInterface::class, true))->toBeTrue();
});

it('MapIntrospector implements MapIntrospectorInterface', function () {
    expect(is_a(MapIntrospector::class, MapIntrospectorInterface::class, true))->toBeTrue();
});

it('WmsHandler and WfsHandler implement OgcHandlerInterface', function () {
    expect(is_a(WmsHandler::class, OgcHandlerInterface::class, true))->toBeTrue()
        ->and(is_a(WfsHandler::class, OgcHandlerInterface::class, true))->toBeTrue();
});

it('every contract is an interface, not a class or trait', function (string $contract) {
    $reflection = new ReflectionClass($contract);

    expect($reflection->isInterface())->toBeTrue()
        ->and($reflection->isTrait())->toBeFalse();
})->with([
    LayerManagerInterface::class,
    MapFileLoaderInterface::class,
    MapIntrospectorInterface::class,
    MapRendererInterface::class,
    OgcHandlerInterface::class,
]);

it('every contract lives in the Contracts namespace', function (string $contract) {
    expect((new ReflectionClass($contract))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Contracts');
})->with([
    LayerManagerInterface::class,
    MapFileLoaderInterface::class,
    MapIntrospectorInterface::class,
    MapRendererInterface::class,
    OgcHandlerInterface::class,
]);

it('every contract method is declared public', function (string $contract) {
    foreach ((new ReflectionClass($contract))->getMethods() as $method) {
        expect($method->isPublic())->toBeTrue();
    }
})->with([
    LayerManagerInterface::class,
    MapFileLoaderInterface::class,
    MapIntrospectorInterface::class,
    MapRendererInterface::class,
    OgcHandlerInterface::class,
]);

it('LayerManagerInterface methods have stable signatures', function () {
    $reflection = new ReflectionClass(LayerManagerInterface::class);

    expect((string) $reflection->getMethod('all')->getReturnType())->toBe(Collection::class)
        ->and((string) $reflection->getMethod('count')->getReturnType())->toBe('int')
        ->and((string) $reflection->getMethod('findOrFail')->getReturnType())->toBe(LayerInfo::class);
});

it('MapFileLoaderInterface declares return types', function () {
    $reflection = new ReflectionClass(MapFileLoaderInterface::class);

    expect((string) $reflection->getMethod('isLoaded')->getReturnType())->toBe('bool');
});

it('MapRendererInterface render() returns MapImage', function () {
    $reflection = new ReflectionClass(MapRendererInterface::class);

    expect((string) $reflection->getMethod('render')->getReturnType())->toBe(MapImage::class)
        ->and((string) $reflection->getMethod('legend')->getReturnType())->toBe(MapImage::class)
        ->and((string) $reflection->getMethod('scalebar')->getReturnType())->toBe(MapImage::class);
});

it('OgcHandlerInterface service() returns OgcService', function () {
    $reflection = new ReflectionClass(OgcHandlerInterface::class);

    expect((string) $reflection->getMethod('service')->getReturnType())
        ->toBe(OgcService::class);
});
