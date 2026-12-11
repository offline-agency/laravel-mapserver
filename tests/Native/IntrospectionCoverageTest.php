<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Exceptions\IntrospectionException;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;

$fixture = static fn (string $name): string => (string) realpath(__DIR__.'/../Fixtures/'.$name);

it('reports no projection when MapScript returns a definition without a known prefix', function () use ($fixture) {
    $loader = (new MapFileLoader)->load($fixture('cov-api-projection.map'));

    expect($loader->getMapObj()->getProjection())->toBe('+datum=WGS84 +proj=longlat');

    $info = (new MapIntrospector($loader))->info();

    expect($info)->toBeInstanceOf(MapInfo::class)
        ->and($info->name)->toBe('cov_projection')
        ->and($info->projection)->toBeNull();
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('wraps a map unit that has no MapUnit case in an IntrospectionException', function () use ($fixture) {
    $loader = (new MapFileLoader)->load($fixture('render.map'));
    $loader->getMapObj()->units = 99;

    expect(fn () => (new MapIntrospector($loader))->info())
        ->toThrow(IntrospectionException::class, 'Unknown MapScript map unit: 99');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('wraps a missing map in an IntrospectionException for metadata(), outputFormats() and classes()', function (string $method, array $args) {
    $introspector = new MapIntrospector(new MapFileLoader);

    expect(fn () => $introspector->{$method}(...$args))
        ->toThrow(IntrospectionException::class, 'No map file has been loaded');
})->with([
    'metadata' => ['metadata', []],
    'outputFormats' => ['outputFormats', []],
    'classes' => ['classes', ['left_half']],
])->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('keeps an output format whose image mode has no ImageMode case, without a mode', function () use ($fixture) {
    $loader = (new MapFileLoader)->load($fixture('cov-api-projection.map'));
    // MS_IMAGEMODE_NULL (7): valid in MapScript, not representable as ImageMode.
    $loader->getMapObj()->getOutputFormat(0)->imagemode = 7;

    $formats = (new MapIntrospector($loader))->outputFormats();

    expect($formats)->toHaveCount(1)
        ->and($formats->first()?->extension)->toBe('png')
        ->and($formats->first()?->imageMode)->toBeNull();
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('reports no projection and no connection type for values outside the DTO enums', function () use ($fixture) {
    $loader = (new MapFileLoader)->load($fixture('cov-api-projection.map'));

    $layer = (new LayerManager($loader))->findOrFail('uvraster');

    expect($loader->getMapObj()->getLayerByName('uvraster')?->connectiontype)->toBe(MS_UVRASTER)
        ->and($layer->projection)->toBeNull()
        ->and($layer->connectionType)->toBeNull()
        ->and($layer->toArray()['connectionType'])->toBeNull();
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
