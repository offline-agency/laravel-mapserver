<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/test.map');
    $this->manager = new LayerManager($this->loader);
});

it('returns all layers as a collection', function () {
    $layers = $this->manager->all();

    expect($layers)->toBeInstanceOf(Collection::class)
        ->and($layers)->not->toBeEmpty()
        ->and($layers->first())->toBeInstanceOf(LayerInfo::class);
});

it('finds a layer by name', function () {
    $layer = $this->manager->find('test_layer');

    expect($layer)->toBeInstanceOf(LayerInfo::class)
        ->and($layer->name)->toBe('test_layer')
        ->and($layer->type)->toBe(LayerType::Polygon);
});

it('returns null for unknown layer name', function () {
    expect($this->manager->find('nonexistent'))->toBeNull();
});

it('throws on findOrFail for unknown layer', function () {
    $this->manager->findOrFail('nonexistent');
})->throws(LayerNotFoundException::class);

it('enables and disables layers', function () {
    $this->manager->disable('test_layer');
    $layer = $this->manager->find('test_layer');
    expect($layer->status)->toBe(Status::Off);

    $this->manager->enable('test_layer');
    $layer = $this->manager->find('test_layer');
    expect($layer->status)->toBe(Status::On);
});

it('toggles a layer', function () {
    $this->manager->toggle('test_layer');
    $layer = $this->manager->find('test_layer');
    expect($layer->status)->toBe(Status::Off);

    $this->manager->toggle('test_layer');
    $layer = $this->manager->find('test_layer');
    expect($layer->status)->toBe(Status::On);
});

it('counts layers', function () {
    expect($this->manager->count())->toBeGreaterThan(0);
});

it('throws LayerNotFoundException for enable on unknown layer', function () {
    $this->manager->enable('nonexistent');
})->throws(LayerNotFoundException::class);

it('throws LayerNotFoundException for disable on unknown layer', function () {
    $this->manager->disable('nonexistent');
})->throws(LayerNotFoundException::class);

it('supports fluent chaining', function () {
    $result = $this->manager
        ->enable('test_layer')
        ->disable('test_layer')
        ->enable('test_layer');

    expect($result)->toBeInstanceOf(LayerManager::class);
});
