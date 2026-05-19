<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

const SERVICE_CLASSES = [
    LayerManager::class,
    MapFileLoader::class,
    MapIntrospector::class,
    MapRenderer::class,
    OgcRequestFactory::class,
    WfsHandler::class,
    WmsHandler::class,
];

it('every Service class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(SERVICE_CLASSES);

it('every Service class lives in the Services namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Services');
})->with(SERVICE_CLASSES);
