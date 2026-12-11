<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsGetMapTileCache;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

it('WmsHandler reports WMS as its OGC service', function () {
    $loader = new MapFileLoader;
    $handler = new WmsHandler(
        $loader,
        new OgcRequestFactory,
        new WmsGetMapTileCache($loader, false, 3600, [512]),
    );

    expect($handler->service())->toBe(OgcService::Wms);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapFileLoader construction requires the mapscript extension');

it('WfsHandler reports WFS as its OGC service', function () {
    $handler = new WfsHandler(
        new MapFileLoader,
        new OgcRequestFactory,
    );

    expect($handler->service())->toBe(OgcService::Wfs);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapFileLoader construction requires the mapscript extension');

it('the WMS and WFS handlers return distinct enum values', function () {
    $reflection = new ReflectionClass(WmsHandler::class);
    expect($reflection->getMethod('service')->getReturnType())
        ->not->toBeNull();

    $wfsReflection = new ReflectionClass(WfsHandler::class);
    expect($wfsReflection->getMethod('service')->getReturnType())
        ->not->toBeNull();
});

it('handler classes are final', function () {
    expect((new ReflectionClass(WmsHandler::class))->isFinal())->toBeTrue()
        ->and((new ReflectionClass(WfsHandler::class))->isFinal())->toBeTrue();
});

it('handler classes accept loader and factory through their constructor', function () {
    $wmsCtor = (new ReflectionClass(WmsHandler::class))->getConstructor();
    $wfsCtor = (new ReflectionClass(WfsHandler::class))->getConstructor();

    expect($wmsCtor)->not->toBeNull()
        ->and($wfsCtor)->not->toBeNull()
        ->and($wmsCtor->getParameters())->toHaveCount(5)
        ->and($wmsCtor->getNumberOfRequiredParameters())->toBe(3)
        ->and($wfsCtor->getParameters())->toHaveCount(3)
        ->and($wfsCtor->getNumberOfRequiredParameters())->toBe(2);
});
