<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    config()->set('mapserver.maps.main.mapfile', __DIR__.'/../../Fixtures/wms.map');
});

it('resolves LayerManager from the container', function () {
    expect(app(LayerManager::class))->toBeInstanceOf(LayerManager::class);
});

it('resolves LayerManagerInterface from the container', function () {
    expect(app(LayerManagerInterface::class))->toBeInstanceOf(LayerManagerInterface::class);
});

it('resolves MapIntrospector from the container', function () {
    expect(app(MapIntrospector::class))->toBeInstanceOf(MapIntrospector::class);
});

it('resolves MapIntrospectorInterface from the container', function () {
    expect(app(MapIntrospectorInterface::class))->toBeInstanceOf(MapIntrospectorInterface::class);
});

it('resolves WmsHandler from the container', function () {
    expect(app(WmsHandler::class))->toBeInstanceOf(WmsHandler::class);
});

it('resolves WfsHandler from the container', function () {
    expect(app(WfsHandler::class))->toBeInstanceOf(WfsHandler::class);
});

it('resolved WmsHandler reports the WMS service', function () {
    expect(app(WmsHandler::class)->service())
        ->toBe(OgcService::Wms);
});

it('resolved WfsHandler reports the WFS service', function () {
    expect(app(WfsHandler::class)->service())
        ->toBe(OgcService::Wfs);
});

it('container resolves the LayerManager of the current connection, shared by the manager', function () {
    expect(app(LayerManager::class))->toBe(app(LayerManager::class));
});

it('container resolves the MapIntrospector of the current connection, shared by the manager', function () {
    expect(app(MapIntrospector::class))->toBe(app(MapIntrospector::class));
});

it('resolved LayerManager exposes a count via mapscript', function () {
    expect(app(LayerManager::class)->count())->toBeGreaterThanOrEqual(0);
});

it('resolved MapIntrospector returns a MapInfo', function () {
    expect(app(MapIntrospector::class)->info())
        ->toBeInstanceOf(MapInfo::class);
});

it('container resolves WmsHandler and WfsHandler to distinct instances', function () {
    expect(app(WmsHandler::class))->not->toBe(app(WfsHandler::class));
});

it('container-resolved LayerManager and its interface alias share the concrete class', function () {
    expect(app(LayerManagerInterface::class))->toBeInstanceOf(LayerManager::class);
});

it('container-resolved MapIntrospector and its interface alias share the concrete class', function () {
    expect(app(MapIntrospectorInterface::class))->toBeInstanceOf(MapIntrospector::class);
});

it('container-resolved WmsHandler dispatches a GetCapabilities request successfully', function () {
    $handler = app(WmsHandler::class);
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    expect($handler->handleRequest($request)->getStatusCode())->toBe(200);
});

it('container-resolved WfsHandler dispatches a GetCapabilities request successfully', function () {
    $handler = app(WfsHandler::class);
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    expect($handler->handleRequest($request)->getStatusCode())->toBe(200);
});

it('container-resolved LayerManagerInterface returns the same class as LayerManager', function () {
    expect(app(LayerManagerInterface::class)::class)->toBe(LayerManager::class);
});

it('container-resolved MapIntrospectorInterface returns the same class as MapIntrospector', function () {
    expect(app(MapIntrospectorInterface::class)::class)->toBe(MapIntrospector::class);
});

it('container-resolved WmsHandler exposes its loader through introspection', function () {
    $handler = app(WmsHandler::class);
    $ref = new ReflectionObject($handler);

    expect($ref->getProperty('loader')->getValue($handler))
        ->toBeInstanceOf(MapFileLoader::class);
});

it('container-resolved WfsHandler exposes its loader through introspection', function () {
    $handler = app(WfsHandler::class);
    $ref = new ReflectionObject($handler);

    expect($ref->getProperty('loader')->getValue($handler))
        ->toBeInstanceOf(MapFileLoader::class);
});

it('container-resolved LayerManager exposes its loader through introspection', function () {
    $manager = app(LayerManager::class);
    $ref = new ReflectionObject($manager);

    expect($ref->getProperty('loader')->getValue($manager))
        ->toBeInstanceOf(MapFileLoader::class);
});

it('container-resolved MapIntrospector exposes its loader through introspection', function () {
    $introspector = app(MapIntrospector::class);
    $ref = new ReflectionObject($introspector);

    expect($ref->getProperty('loader')->getValue($introspector))
        ->toBeInstanceOf(MapFileLoader::class);
});
