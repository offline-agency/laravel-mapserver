<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;

it('throws ExtensionNotLoadedException when mapscript is not loaded', function () {
    new MapFileLoader;
})->skip(
    fn () => extension_loaded('mapscript'),
    'MapScript extension is loaded, cannot test missing extension'
)->throws(ExtensionNotLoadedException::class);

it('throws MapFileNotFoundException for nonexistent file', function () {
    $loader = new MapFileLoader;
    $loader->load('/nonexistent/path/test.map');
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
)->throws(MapFileNotFoundException::class);

it('loads a valid map file', function () {
    $loader = new MapFileLoader;
    $result = $loader->load(__DIR__.'/../../Fixtures/test.map');

    expect($result)->toBeInstanceOf(MapFileLoader::class)
        ->and($loader->isLoaded())->toBeTrue()
        ->and($loader->getMapFilePath())->toContain('test.map');
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('returns false for isLoaded before loading', function () {
    $loader = new MapFileLoader;

    expect($loader->isLoaded())->toBeFalse()
        ->and($loader->getMapFilePath())->toBeNull();
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('provides access to mapObj via getMapObj', function () {
    $loader = new MapFileLoader;
    $loader->load(__DIR__.'/../../Fixtures/test.map');

    expect($loader->getMapObj())->toBeObject();
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('throws LogicException when getMapObj called before load', function () {
    $loader = new MapFileLoader;
    $loader->getMapObj();
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
)->throws(\LogicException::class, 'No map file has been loaded');
