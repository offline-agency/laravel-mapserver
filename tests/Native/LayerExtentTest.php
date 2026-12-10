<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;

it('surfaces the EXTENT declared on a layer', function () {
    config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../Fixtures/render.map')]);

    $extent = mapserver()->layers()->findOrFail('left_half')->extent;

    expect($extent)->toBeInstanceOf(BoundingBox::class)
        ->and($extent?->toArray())->toBe([0.0, 0.0, 32.0, 48.0]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('writes a BoundingBox into a real SWIG rectObj', function () {
    $map = new mapObj(realpath(__DIR__.'/../Fixtures/render.map'));

    (new BoundingBox(1.5, 2.5, 3.5, 4.5))->applyTo($map->extent);

    expect([$map->extent->minx, $map->extent->miny, $map->extent->maxx, $map->extent->maxy])
        ->toBe([1.5, 2.5, 3.5, 4.5]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('reports the layer opacity through getOpacity(): 100 when unset', function () {
    config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../Fixtures/render.map')]);

    expect(mapserver()->layers()->findOrFail('left_half')->opacity)->toBe(100);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
