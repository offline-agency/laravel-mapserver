<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/layer-attrs.map');
    $this->manager = new LayerManager($this->loader);
    $this->introspector = new MapIntrospector($this->loader);
});

it('reports the configured opacity value for scaled_layer', function () {
    $layer = $this->manager->findOrFail('scaled_layer');

    expect($layer->opacity)->toBe(50);
});

it('reports the configured scale denominators for scaled_layer', function () {
    $layer = $this->manager->findOrFail('scaled_layer');

    expect($layer->minScaleDenom)->toBe(1000.0)
        ->and($layer->maxScaleDenom)->toBe(1000000.0);
});

it('reports null scale denominators when none are configured', function () {
    $layer = $this->manager->findOrFail('bare_layer');

    expect($layer->minScaleDenom)->toBeNull()
        ->and($layer->maxScaleDenom)->toBeNull();
});

it('reports layer-level metadata when defined', function () {
    $layer = $this->manager->findOrFail('scaled_layer');

    expect($layer->metadata)->toHaveKey('title')
        ->and($layer->metadata['title'])->toBe('Scaled Layer')
        ->and($layer->metadata)->toHaveKey('abstract');
});

it('reports an empty metadata array when no METADATA block is present', function () {
    $layer = $this->manager->findOrFail('bare_layer');

    expect($layer->metadata)->toBe([]);
});

it('reports the Off status for a layer declared STATUS OFF', function () {
    $layer = $this->manager->findOrFail('bare_layer');

    expect($layer->status)->toBe(Status::Off);
});

it('reports the Line type for a TYPE LINE layer', function () {
    $layer = $this->manager->findOrFail('bare_layer');

    expect($layer->type)->toBe(LayerType::Line);
});

it('reports a non-null projection when the layer declares one', function () {
    $layer = $this->manager->findOrFail('scaled_layer');

    expect($layer->projection)->not->toBeNull();
});

it('returns indexed LayerInfo entries from all() that match find() per name', function () {
    foreach ($this->manager->all() as $info) {
        $found = $this->manager->find($info->name);
        expect($found->index)->toBe($info->index);
    }
});

it('MapIntrospector::info reports two layers for the layer-attrs fixture', function () {
    expect($this->introspector->info()->layerCount)->toBe(2);
});

it('LayerManager::count matches the configured layer count', function () {
    expect($this->manager->count())->toBe(2);
});

it('disable on the scaled_layer flips its status to Off', function () {
    $this->manager->disable('scaled_layer');

    expect($this->manager->findOrFail('scaled_layer')->status)->toBe(Status::Off);
});

it('classes() returns a single ClassInfo entry per configured layer', function () {
    foreach (['scaled_layer', 'bare_layer'] as $name) {
        expect($this->introspector->classes($name)->count())->toBe(1);
    }
});

it('all() returns layers in the declared file order', function () {
    $names = $this->manager->all()
        ->map(fn (LayerInfo $info): string => $info->name)
        ->all();

    expect($names)->toBe(['scaled_layer', 'bare_layer']);
});

it('scaled_layer is enabled and bare_layer is disabled by fixture defaults', function () {
    expect($this->manager->findOrFail('scaled_layer')->status)->toBe(Status::On)
        ->and($this->manager->findOrFail('bare_layer')->status)->toBe(Status::Off);
});

it('toggle on a STATUS OFF layer turns it on', function () {
    $this->manager->toggle('bare_layer');

    expect($this->manager->findOrFail('bare_layer')->status)->toBe(Status::On);
});

it('opacity is 100 (opaque) for a layer without a COMPOSITE OPACITY', function () {
    expect($this->manager->findOrFail('bare_layer')->opacity)->toBe(100);
});

it('numClasses reflects the number of CLASS blocks in the fixture', function () {
    foreach (['scaled_layer', 'bare_layer'] as $name) {
        expect($this->manager->findOrFail($name)->numClasses)->toBe(1);
    }
});

it('LayerInfo::toArray serializes the configured opacity', function () {
    expect($this->manager->findOrFail('scaled_layer')->toArray()['opacity'])->toBe(50);
});

it('LayerInfo::toArray serializes the configured scale denominators', function () {
    $array = $this->manager->findOrFail('scaled_layer')->toArray();

    expect($array['minScaleDenom'])->toBe(1000.0)
        ->and($array['maxScaleDenom'])->toBe(1000000.0);
});

it('LayerInfo::toArray serializes the projection definition as a string for layers with PROJECTION', function () {
    $array = $this->manager->findOrFail('scaled_layer')->toArray();

    expect($array['projection'])->toBeString()->not->toBeEmpty();
});

it('LayerInfo::toArray serializes the projection as null for layers without PROJECTION', function () {
    $array = $this->manager->findOrFail('bare_layer')->toArray();

    expect($array['projection'])->toBeNull();
});

it('LayerInfo::toArray serializes metadata as an array', function () {
    foreach (['scaled_layer', 'bare_layer'] as $name) {
        $array = $this->manager->findOrFail($name)->toArray();
        expect($array['metadata'])->toBeArray();
    }
});

it('disabling a layer that is already disabled keeps it disabled', function () {
    $this->manager->disable('bare_layer');
    $this->manager->disable('bare_layer');

    expect($this->manager->findOrFail('bare_layer')->status)->toBe(Status::Off);
});

it('enabling a layer that is already enabled keeps it enabled', function () {
    $this->manager->enable('scaled_layer');
    $this->manager->enable('scaled_layer');

    expect($this->manager->findOrFail('scaled_layer')->status)->toBe(Status::On);
});

it('mass-disable using variadic args turns off both layers in one event', function () {
    $this->manager->disable('scaled_layer', 'bare_layer');

    expect($this->manager->findOrFail('scaled_layer')->status)->toBe(Status::Off)
        ->and($this->manager->findOrFail('bare_layer')->status)->toBe(Status::Off);
});

it('mass-enable using variadic args turns on both layers in one event', function () {
    $this->manager->enable('scaled_layer', 'bare_layer');

    expect($this->manager->findOrFail('scaled_layer')->status)->toBe(Status::On)
        ->and($this->manager->findOrFail('bare_layer')->status)->toBe(Status::On);
});

it('classes() entries on scaled_layer expose a non-null name', function () {
    $class = $this->introspector->classes('scaled_layer')->first();

    expect($class->name)->toBe('default');
});

it('toArray on a Polygon layer reports type=polygon', function () {
    expect($this->manager->findOrFail('scaled_layer')->toArray()['type'])->toBe('polygon');
});

it('toArray on a Line layer reports type=line', function () {
    expect($this->manager->findOrFail('bare_layer')->toArray()['type'])->toBe('line');
});

it('FEATURE-only layers have no connection or data and read as Local (MS_INLINE)', function () {
    foreach (['scaled_layer', 'bare_layer'] as $name) {
        $layer = $this->manager->findOrFail($name);
        expect($layer->connection)->toBeNull()
            ->and($layer->data)->toBeNull()
            ->and($layer->connectionType)->toBe(ConnectionType::Local);
    }
});

it('FEATURE-only layer toArray serializes connection-related keys as null', function () {
    $array = $this->manager->findOrFail('bare_layer')->toArray();

    expect($array['connection'])->toBeNull()
        ->and($array['data'])->toBeNull()
        ->and($array['connectionType'])->toBe('local');
});

it('LayerInfo reports no extent for a FEATURE-only layer without EXTENT', function () {
    // The declared EXTENT is reported; it is not computed from the features.
    expect($this->manager->findOrFail('scaled_layer')->extent)->toBeNull();
});

it('setFilter on bare_layer keeps it chainable', function () {
    expect($this->manager->setFilter('bare_layer', '[id]=1'))->toBeInstanceOf(LayerManager::class);
});

it('setData on bare_layer keeps it chainable', function () {
    expect($this->manager->setData('bare_layer', 'data_value'))->toBeInstanceOf(LayerManager::class);
});

it('toggling scaled_layer and bare_layer independently does not affect the other', function () {
    $this->manager->toggle('scaled_layer');
    expect($this->manager->findOrFail('bare_layer')->status)->toBe(Status::Off);

    $this->manager->toggle('bare_layer');
    expect($this->manager->findOrFail('scaled_layer')->status)->toBe(Status::Off);
});

it('introspector classes() of bare_layer reports the default class', function () {
    $class = $this->introspector->classes('bare_layer')->first();

    expect($class->name)->toBe('default')->and($class->index)->toBe(0);
});
