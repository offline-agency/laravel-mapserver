<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\OgcHandlerInterface;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

it('LayerManager is final and implements LayerManagerInterface', function () {
    $reflection = new ReflectionClass(LayerManager::class);

    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->implementsInterface(LayerManagerInterface::class))->toBeTrue();
});

it('LayerManager constructor accepts a MapFileLoader', function () {
    $ctor = (new ReflectionClass(LayerManager::class))->getConstructor();
    expect($ctor)->not->toBeNull()
        ->and($ctor->getParameters())->toHaveCount(1)
        ->and((string) $ctor->getParameters()[0]->getType())->toBe(MapFileLoader::class);
});

it('LayerManager mutation methods return self for fluent chaining', function () {
    $reflection = new ReflectionClass(LayerManager::class);

    foreach (['enable', 'disable', 'toggle', 'setFilter', 'setData'] as $method) {
        expect((string) $reflection->getMethod($method)->getReturnType())->toBe(LayerManager::class);
    }
});

it('LayerManager::find returns nullable LayerInfo', function () {
    $type = (new ReflectionClass(LayerManager::class))->getMethod('find')->getReturnType();

    expect($type)->not->toBeNull()
        ->and($type->allowsNull())->toBeTrue();
});

it('LayerManager::findOrFail returns a non-null LayerInfo', function () {
    $reflection = (new ReflectionClass(LayerManager::class))->getMethod('findOrFail');

    expect((string) $reflection->getReturnType())->toBe(LayerInfo::class)
        ->and($reflection->getReturnType()->allowsNull())->toBeFalse();
});

it('LayerManager::all and ::count expose Collection/int return types', function () {
    $reflection = new ReflectionClass(LayerManager::class);

    expect((string) $reflection->getMethod('all')->getReturnType())->toBe(Collection::class)
        ->and((string) $reflection->getMethod('count')->getReturnType())->toBe('int');
});

it('LayerManager::enable and ::disable accept variadic string names', function () {
    $reflection = new ReflectionClass(LayerManager::class);

    foreach (['enable', 'disable'] as $method) {
        $params = $reflection->getMethod($method)->getParameters();
        expect($params)->toHaveCount(1)
            ->and($params[0]->isVariadic())->toBeTrue()
            ->and((string) $params[0]->getType())->toBe('string');
    }
});

it('MapIntrospector is final and implements MapIntrospectorInterface', function () {
    $reflection = new ReflectionClass(MapIntrospector::class);

    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->implementsInterface(MapIntrospectorInterface::class))->toBeTrue();
});

it('MapIntrospector constructor accepts a MapFileLoader', function () {
    $ctor = (new ReflectionClass(MapIntrospector::class))->getConstructor();
    expect($ctor)->not->toBeNull()
        ->and($ctor->getParameters())->toHaveCount(1)
        ->and((string) $ctor->getParameters()[0]->getType())->toBe(MapFileLoader::class);
});

it('MapIntrospector exposes the four interface methods with expected return types', function () {
    $reflection = new ReflectionClass(MapIntrospector::class);

    expect((string) $reflection->getMethod('info')->getReturnType())->toBe(MapInfo::class)
        ->and((string) $reflection->getMethod('metadata')->getReturnType())->toBe('array')
        ->and((string) $reflection->getMethod('outputFormats')->getReturnType())->toBe(Collection::class)
        ->and((string) $reflection->getMethod('classes')->getReturnType())->toBe(Collection::class);
});

it('MapIntrospector decorates introspection methods with NoDiscard', function () {
    $reflection = new ReflectionClass(MapIntrospector::class);

    foreach (['info', 'metadata', 'outputFormats', 'classes'] as $method) {
        expect($reflection->getMethod($method)->getAttributes(NoDiscard::class))->not->toBeEmpty();
    }
});

it('MapIntrospector::classes requires a string layerName parameter', function () {
    $params = (new ReflectionClass(MapIntrospector::class))->getMethod('classes')->getParameters();

    expect($params)->toHaveCount(1)
        ->and($params[0]->getName())->toBe('layerName')
        ->and((string) $params[0]->getType())->toBe('string');
});

it('WmsHandler is final and implements OgcHandlerInterface', function () {
    $reflection = new ReflectionClass(WmsHandler::class);

    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->implementsInterface(OgcHandlerInterface::class))->toBeTrue();
});

it('WfsHandler is final and implements OgcHandlerInterface', function () {
    $reflection = new ReflectionClass(WfsHandler::class);

    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->implementsInterface(OgcHandlerInterface::class))->toBeTrue();
});

it('WmsHandler and WfsHandler advertise OgcService as service() return type', function () {
    expect((string) (new ReflectionClass(WmsHandler::class))->getMethod('service')->getReturnType())->toBe(OgcService::class)
        ->and((string) (new ReflectionClass(WfsHandler::class))->getMethod('service')->getReturnType())->toBe(OgcService::class);
});

it('WmsHandler and WfsHandler advertise Response as handleRequest return type', function () {
    expect((string) (new ReflectionClass(WmsHandler::class))->getMethod('handleRequest')->getReturnType())->toBe(Response::class)
        ->and((string) (new ReflectionClass(WfsHandler::class))->getMethod('handleRequest')->getReturnType())->toBe(Response::class);
});

it('the OGC handlers keep their dispatch method private', function () {
    foreach ([WmsHandler::class, WfsHandler::class] as $class) {
        $reflection = new ReflectionClass($class);
        expect($reflection->hasMethod('dispatch'))->toBeTrue()
            ->and($reflection->getMethod('dispatch')->isPrivate())->toBeTrue();
    }
});

it('the OGC handlers take loader and request factory through their constructor', function () {
    foreach ([WmsHandler::class => 5, WfsHandler::class => 3] as $class => $count) {
        $ctor = (new ReflectionClass($class))->getConstructor();
        expect($ctor)->not->toBeNull()
            ->and($ctor->getParameters())->toHaveCount($count)
            ->and((string) $ctor->getParameters()[0]->getType())->toBe(MapFileLoaderInterface::class)
            ->and((string) $ctor->getParameters()[1]->getType())->toBe(OgcRequestFactory::class);
    }
});

it('the OGC handlers declare their constructor params as readonly promoted properties', function () {
    foreach ([WmsHandler::class, WfsHandler::class] as $class) {
        $params = (new ReflectionClass($class))->getConstructor()->getParameters();
        foreach ($params as $param) {
            expect($param->isPromoted())->toBeTrue();
        }
    }
});

it('LayerManager and MapIntrospector promote their loader to a readonly property', function () {
    foreach ([LayerManager::class, MapIntrospector::class] as $class) {
        $params = (new ReflectionClass($class))->getConstructor()->getParameters();
        expect($params[0]->isPromoted())->toBeTrue();
    }
});

it('LayerManager exposes only the interface plus its private helpers', function () {
    $public = array_map(
        fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(LayerManager::class))->getMethods(ReflectionMethod::IS_PUBLIC),
    );
    sort($public);

    expect($public)->toBe([
        '__construct',
        'all',
        'count',
        'disable',
        'enable',
        'find',
        'findOrFail',
        'setData',
        'setFilter',
        'toggle',
    ]);
});

it('MapIntrospector exposes only the interface methods publicly', function () {
    $public = array_map(
        fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(MapIntrospector::class))->getMethods(ReflectionMethod::IS_PUBLIC),
    );
    sort($public);

    expect($public)->toBe(['__construct', 'classes', 'info', 'metadata', 'outputFormats']);
});

it('OGC handlers only expose service() and handleRequest() publicly', function () {
    foreach ([WmsHandler::class, WfsHandler::class] as $class) {
        $public = array_map(
            fn (ReflectionMethod $m): string => $m->getName(),
            (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC),
        );
        sort($public);

        expect($public)->toBe(['__construct', 'handleRequest', 'service']);
    }
});

it('LayerManager::toggle accepts a single string layer name', function () {
    $params = (new ReflectionClass(LayerManager::class))->getMethod('toggle')->getParameters();

    expect($params)->toHaveCount(1)
        ->and($params[0]->isVariadic())->toBeFalse()
        ->and((string) $params[0]->getType())->toBe('string');
});

it('LayerManager::setFilter and ::setData accept two string parameters', function () {
    $reflection = new ReflectionClass(LayerManager::class);

    foreach (['setFilter', 'setData'] as $method) {
        $params = $reflection->getMethod($method)->getParameters();
        expect($params)->toHaveCount(2)
            ->and((string) $params[0]->getType())->toBe('string')
            ->and((string) $params[1]->getType())->toBe('string');
    }
});

it('OGC handlers accept Request and return Response as handleRequest signature', function () {
    foreach ([WmsHandler::class, WfsHandler::class] as $class) {
        $method = (new ReflectionClass($class))->getMethod('handleRequest');
        $params = $method->getParameters();
        expect($params)->toHaveCount(1)
            ->and((string) $params[0]->getType())->toBe(Request::class);
    }
});

it('targeted services have no abstract methods', function (string $class) {
    $abstract = array_filter(
        (new ReflectionClass($class))->getMethods(),
        fn (ReflectionMethod $m): bool => $m->isAbstract(),
    );

    expect($abstract)->toBe([]);
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('targeted services have no static methods', function (string $class) {
    $static = (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_STATIC);

    expect($static)->toBe([]);
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('LayerManager::find parameter is non-variadic and named name', function () {
    $params = (new ReflectionClass(LayerManager::class))->getMethod('find')->getParameters();

    expect($params)->toHaveCount(1)
        ->and($params[0]->getName())->toBe('name')
        ->and($params[0]->isVariadic())->toBeFalse();
});

it('LayerManager and MapIntrospector classes have no class-level attributes', function () {
    expect((new ReflectionClass(LayerManager::class))->getAttributes())->toBe([])
        ->and((new ReflectionClass(MapIntrospector::class))->getAttributes())->toBe([]);
});

it('targeted services have exactly the required constructor parameter count', function (string $class, int $expected) {
    $ctor = (new ReflectionClass($class))->getConstructor();

    expect($ctor->getNumberOfRequiredParameters())->toBe($expected)
        ->and($ctor->getNumberOfParameters())->toBe($expected);
})->with([
    'LayerManager has 1 required param' => [LayerManager::class, 1],
    'MapIntrospector has 1 required param' => [MapIntrospector::class, 1],
]);

it('LayerManager interface methods are all implemented', function () {
    $reflection = new ReflectionClass(LayerManager::class);

    foreach ((new ReflectionClass(LayerManagerInterface::class))->getMethods() as $method) {
        expect($reflection->hasMethod($method->getName()))->toBeTrue();
    }
});

it('MapIntrospector interface methods are all implemented', function () {
    $reflection = new ReflectionClass(MapIntrospector::class);

    foreach ((new ReflectionClass(MapIntrospectorInterface::class))->getMethods() as $method) {
        expect($reflection->hasMethod($method->getName()))->toBeTrue();
    }
});

it('OGC handlers implement every method from OgcHandlerInterface', function (string $class) {
    $reflection = new ReflectionClass($class);

    foreach ((new ReflectionClass(OgcHandlerInterface::class))->getMethods() as $method) {
        expect($reflection->hasMethod($method->getName()))->toBeTrue();
    }
})->with([WmsHandler::class, WfsHandler::class]);

it('targeted services declare their primary constructor parameter as a private readonly property', function (string $class) {
    $reflection = new ReflectionClass($class);
    $param = $reflection->getConstructor()->getParameters()[0];
    $property = $reflection->getProperty($param->getName());

    expect($property->isPrivate())->toBeTrue()
        ->and($property->isReadOnly())->toBeTrue();
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('targeted services do not extend any parent class beyond stdClass', function (string $class) {
    $parent = (new ReflectionClass($class))->getParentClass();

    expect($parent)->toBeFalse();
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('OGC handler loader property is private readonly typed to MapFileLoader', function (string $class) {
    $property = (new ReflectionClass($class))->getProperty('loader');

    expect($property->isPrivate())->toBeTrue()
        ->and($property->isReadOnly())->toBeTrue()
        ->and((string) $property->getType())->toBe(MapFileLoaderInterface::class);
})->with([WmsHandler::class, WfsHandler::class]);

it('OGC handler requestFactory property is private readonly typed to OgcRequestFactory', function (string $class) {
    $property = (new ReflectionClass($class))->getProperty('requestFactory');

    expect($property->isPrivate())->toBeTrue()
        ->and($property->isReadOnly())->toBeTrue()
        ->and((string) $property->getType())->toBe(OgcRequestFactory::class);
})->with([WmsHandler::class, WfsHandler::class]);

it('LayerManager and MapIntrospector loader property is typed to MapFileLoader', function (string $class) {
    $property = (new ReflectionClass($class))->getProperty('loader');

    expect((string) $property->getType())->toBe(MapFileLoader::class);
})->with([LayerManager::class, MapIntrospector::class]);
