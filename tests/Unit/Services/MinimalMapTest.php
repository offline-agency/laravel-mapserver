<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/minimal.map');
});

it('LayerManager reports zero layers for a layerless map', function () {
    $manager = new LayerManager($this->loader);

    expect($manager->count())->toBe(0)
        ->and($manager->all())->toBeInstanceOf(Collection::class)
        ->and($manager->all()->isEmpty())->toBeTrue();
});

it('LayerManager::find returns null for any name on a layerless map', function () {
    $manager = new LayerManager($this->loader);

    expect($manager->find('anything'))->toBeNull()
        ->and($manager->find(''))->toBeNull();
});

it('MapIntrospector reports the minimal map name and zero layers', function () {
    $info = (new MapIntrospector($this->loader))->info();

    expect($info->name)->toBe('minimal')
        ->and($info->layerCount)->toBe(0);
});

it('MapIntrospector::outputFormats returns a Collection on the minimal map', function () {
    $formats = (new MapIntrospector($this->loader))->outputFormats();

    expect($formats)->toBeInstanceOf(Collection::class);
});

it('MapIntrospector::metadata returns an array (possibly empty) on the minimal map', function () {
    $metadata = (new MapIntrospector($this->loader))->metadata();

    expect($metadata)->toBeArray();
});

it('MapIntrospector::classes throws LayerNotFoundException on the minimal map', function () {
    (void) (new MapIntrospector($this->loader))->classes('whatever');
})->throws(LayerNotFoundException::class);

it('MapIntrospector::info reports the configured 256x256 size for the minimal map', function () {
    $info = (new MapIntrospector($this->loader))->info();

    expect($info->width)->toBe(256)->and($info->height)->toBe(256);
});

it('MapIntrospector extent uses the explicit -1..1 bounds on the minimal map', function () {
    $extent = (new MapIntrospector($this->loader))->info()->extent;

    expect($extent->minX)->toBe(-1.0)
        ->and($extent->minY)->toBe(-1.0)
        ->and($extent->maxX)->toBe(1.0)
        ->and($extent->maxY)->toBe(1.0);
});

it('LayerManager::enable on a layerless map throws LayerNotFoundException', function () {
    (new LayerManager($this->loader))->enable('any');
})->throws(LayerNotFoundException::class);

it('LayerManager::disable on a layerless map throws LayerNotFoundException', function () {
    (new LayerManager($this->loader))->disable('any');
})->throws(LayerNotFoundException::class);

it('LayerManager::toggle on a layerless map throws LayerNotFoundException', function () {
    (new LayerManager($this->loader))->toggle('any');
})->throws(LayerNotFoundException::class);

it('LayerManager::findOrFail on a layerless map throws LayerNotFoundException', function () {
    (new LayerManager($this->loader))->findOrFail('any');
})->throws(LayerNotFoundException::class);
