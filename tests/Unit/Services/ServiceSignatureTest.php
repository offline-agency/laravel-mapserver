<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\OgcHandlerInterface;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

const TARGET_SIGNATURE_PAIRS = [
    'LayerManager' => [LayerManager::class, LayerManagerInterface::class],
    'MapIntrospector' => [MapIntrospector::class, MapIntrospectorInterface::class],
    'WmsHandler' => [WmsHandler::class, OgcHandlerInterface::class],
    'WfsHandler' => [WfsHandler::class, OgcHandlerInterface::class],
];

it('every interface method has a matching method on the implementation', function (string $impl, string $interface) {
    $implReflection = new ReflectionClass($impl);
    $interfaceReflection = new ReflectionClass($interface);

    foreach ($interfaceReflection->getMethods() as $method) {
        expect($implReflection->hasMethod($method->getName()))->toBeTrue();
    }
})->with(TARGET_SIGNATURE_PAIRS);

it('every implementation method that overrides an interface method has the same parameter count', function (string $impl, string $interface) {
    $implReflection = new ReflectionClass($impl);
    $interfaceReflection = new ReflectionClass($interface);

    foreach ($interfaceReflection->getMethods() as $method) {
        $implMethod = $implReflection->getMethod($method->getName());
        expect($implMethod->getNumberOfParameters())
            ->toBe($method->getNumberOfParameters());
    }
})->with(TARGET_SIGNATURE_PAIRS);

it('every implementation method that overrides an interface method preserves return type names (allowing self → concrete class)', function (string $impl, string $interface) {
    $implReflection = new ReflectionClass($impl);
    $interfaceReflection = new ReflectionClass($interface);

    foreach ($interfaceReflection->getMethods() as $method) {
        $implMethod = $implReflection->getMethod($method->getName());
        $interfaceReturn = (string) $method->getReturnType();
        $implReturn = (string) $implMethod->getReturnType();

        if ($interfaceReturn === $interface) {
            // `self` in the interface narrows to the implementation class.
            expect($implReturn)->toBe($impl);
        } else {
            expect($implReturn)->toBe($interfaceReturn);
        }
    }
})->with(TARGET_SIGNATURE_PAIRS);

it('every interface method matches its implementation parameter types', function (string $impl, string $interface) {
    $implReflection = new ReflectionClass($impl);
    $interfaceReflection = new ReflectionClass($interface);

    foreach ($interfaceReflection->getMethods() as $method) {
        $implMethod = $implReflection->getMethod($method->getName());
        $interfaceParams = $method->getParameters();
        $implParams = $implMethod->getParameters();

        foreach ($interfaceParams as $i => $param) {
            expect((string) $implParams[$i]->getType())
                ->toBe((string) $param->getType());
        }
    }
})->with(TARGET_SIGNATURE_PAIRS);

it('every public method on the implementation either overrides an interface or is the constructor', function (string $impl, string $interface) {
    $implReflection = new ReflectionClass($impl);
    $interfaceMethods = array_map(
        fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass($interface))->getMethods(),
    );

    foreach ($implReflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getName() === '__construct') {
            continue;
        }

        expect(in_array($method->getName(), $interfaceMethods, true))->toBeTrue();
    }
})->with(TARGET_SIGNATURE_PAIRS);

it('OGC handler implementations differ only by their service() runtime value', function () {
    $wms = new ReflectionClass(WmsHandler::class);
    $wfs = new ReflectionClass(WfsHandler::class);

    $publicNames = static fn (ReflectionClass $c): array => array_map(
        static fn (ReflectionMethod $m): string => $m->getName(),
        $c->getMethods(ReflectionMethod::IS_PUBLIC),
    );

    expect($publicNames($wms))->toBe($publicNames($wfs));
});

it('OgcHandlerInterface requires both service() and handleRequest()', function () {
    $methods = array_map(
        fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(OgcHandlerInterface::class))->getMethods(),
    );
    sort($methods);

    expect($methods)->toBe(['handleRequest', 'service']);
});

it('LayerManagerInterface declares all 9 public service methods', function () {
    $methods = array_map(
        fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(LayerManagerInterface::class))->getMethods(),
    );
    sort($methods);

    expect($methods)->toBe([
        'all', 'count', 'disable', 'enable', 'find', 'findOrFail',
        'setData', 'setFilter', 'toggle',
    ]);
});

it('MapIntrospectorInterface declares info, metadata, outputFormats and classes', function () {
    $methods = array_map(
        fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(MapIntrospectorInterface::class))->getMethods(),
    );
    sort($methods);

    expect($methods)->toBe(['classes', 'info', 'metadata', 'outputFormats']);
});

it('targeted services share the canonical Services namespace', function (string $impl) {
    expect((new ReflectionClass($impl))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Services');
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('OGC handler constructors take the loader contract and the request factory first', function (string $class) {
    $params = (new ReflectionClass($class))->getConstructor()->getParameters();

    expect((string) $params[0]->getType())->toBe(MapFileLoaderInterface::class)
        ->and((string) $params[1]->getType())->toBe(OgcRequestFactory::class)
        ->and(end($params)->getName())->toBe('mapfileRoot')
        ->and(end($params)->getDefaultValue())->toBe('/mapfiles');
})->with([WmsHandler::class, WfsHandler::class]);

it('LayerManager and MapIntrospector implementations match their interface parameter names', function (string $impl, string $interface) {
    $implReflection = new ReflectionClass($impl);
    $interfaceReflection = new ReflectionClass($interface);

    foreach ($interfaceReflection->getMethods() as $method) {
        $implMethod = $implReflection->getMethod($method->getName());
        $interfaceParams = $method->getParameters();
        $implParams = $implMethod->getParameters();

        foreach ($interfaceParams as $i => $param) {
            expect($implParams[$i]->getName())->toBe($param->getName());
        }
    }
})->with([
    'LayerManager' => [LayerManager::class, LayerManagerInterface::class],
    'MapIntrospector' => [MapIntrospector::class, MapIntrospectorInterface::class],
]);

it('OGC handler implementations match the OgcHandlerInterface parameter names', function (string $impl) {
    $implReflection = new ReflectionClass($impl);
    $interfaceReflection = new ReflectionClass(OgcHandlerInterface::class);

    foreach ($interfaceReflection->getMethods() as $method) {
        $implMethod = $implReflection->getMethod($method->getName());
        $interfaceParams = $method->getParameters();
        $implParams = $implMethod->getParameters();

        foreach ($interfaceParams as $i => $param) {
            expect($implParams[$i]->getName())->toBe($param->getName());
        }
    }
})->with([WmsHandler::class, WfsHandler::class]);

it('every targeted service is registered in a Laravel container by class name', function (string $class) {
    expect(app()->bound($class))->toBeTrue();
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('every targeted service is registered in a Laravel container by interface', function (string $interface) {
    expect(app()->bound($interface))->toBeTrue();
})->with([
    LayerManagerInterface::class,
    MapIntrospectorInterface::class,
]);

it('every targeted service interface lives in the Contracts namespace', function (string $interface) {
    expect((new ReflectionClass($interface))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Contracts');
})->with([
    LayerManagerInterface::class,
    MapIntrospectorInterface::class,
    OgcHandlerInterface::class,
]);

it('every targeted service interface is an interface (not a class or trait)', function (string $interface) {
    expect((new ReflectionClass($interface))->isInterface())->toBeTrue();
})->with([
    LayerManagerInterface::class,
    MapIntrospectorInterface::class,
    OgcHandlerInterface::class,
]);

it('every targeted service interface declares only public methods', function (string $interface) {
    $methods = (new ReflectionClass($interface))->getMethods();

    foreach ($methods as $method) {
        expect($method->isPublic())->toBeTrue();
    }
})->with([
    LayerManagerInterface::class,
    MapIntrospectorInterface::class,
    OgcHandlerInterface::class,
]);

it('every interface method has a return type declared', function (string $interface) {
    $methods = (new ReflectionClass($interface))->getMethods();

    foreach ($methods as $method) {
        expect($method->hasReturnType())->toBeTrue();
    }
})->with([
    LayerManagerInterface::class,
    MapIntrospectorInterface::class,
    OgcHandlerInterface::class,
]);

it('every implementation method has a return type declared', function (string $impl) {
    $reflection = new ReflectionClass($impl);

    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getName() === '__construct') {
            continue;
        }
        expect($method->hasReturnType())->toBeTrue();
    }
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);

it('every interface method parameter has a type declared', function (string $interface) {
    $methods = (new ReflectionClass($interface))->getMethods();

    foreach ($methods as $method) {
        foreach ($method->getParameters() as $param) {
            expect($param->hasType())->toBeTrue();
        }
    }
})->with([
    LayerManagerInterface::class,
    MapIntrospectorInterface::class,
    OgcHandlerInterface::class,
]);

it('every implementation method parameter has a type declared', function (string $impl) {
    $reflection = new ReflectionClass($impl);

    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        foreach ($method->getParameters() as $param) {
            expect($param->hasType())->toBeTrue();
        }
    }
})->with([
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
]);
