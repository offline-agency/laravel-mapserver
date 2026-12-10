<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Enums\MapUnit;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/test.map');
    $this->introspector = new MapIntrospector($this->loader);
    $this->manager = new LayerManager($this->loader);
});

it('info() returns the test fixture name', function () {
    expect($this->introspector->info()->name)->toBe('test');
});

it('info() returns a populated extent for the test fixture', function () {
    $extent = $this->introspector->info()->extent;

    expect($extent)->toBeInstanceOf(BoundingBox::class)
        ->and($extent->minX)->toBe(-180.0)
        ->and($extent->minY)->toBe(-90.0)
        ->and($extent->maxX)->toBe(180.0)
        ->and($extent->maxY)->toBe(90.0);
});

it('info() returns the test fixture layer count of one', function () {
    expect($this->introspector->info()->layerCount)->toBe(1);
});

it('metadata() returns the WMS/WFS metadata defined in the test fixture', function () {
    $metadata = $this->introspector->metadata();

    expect($metadata)->toHaveKey('wms_title')
        ->and($metadata['wms_title'])->toBe('Test WMS')
        ->and($metadata)->toHaveKey('wfs_title');
});

it('classes() returns the default class for the test_layer', function () {
    $classes = $this->introspector->classes('test_layer');

    expect($classes->count())->toBe(1)
        ->and($classes->first()->name)->toBe('default');
});

it('LayerManager::find reports no extent for a layer without EXTENT', function () {
    // MapServer leaves an unset layer extent at -1,-1,-1,-1
    expect($this->manager->findOrFail('test_layer')->extent)->toBeNull();
});

it('MapInfo and LayerManager agree on the test fixture layer count', function () {
    expect($this->introspector->info()->layerCount)->toBe($this->manager->count());
});

it('info() returns a MapInfo instance', function () {
    expect($this->introspector->info())->toBeInstanceOf(MapInfo::class);
});

it('info() reports a 800x600 image size for the test fixture', function () {
    $info = $this->introspector->info();

    expect($info->width)->toBe(800)->and($info->height)->toBe(600);
});

it('info() reports the METERS unit declared in the test fixture', function () {
    expect($this->introspector->info()->units)
        ->toBe(MapUnit::Meters);
});

it('metadata() exposes the wms_onlineresource entry from the fixture', function () {
    expect($this->introspector->metadata())
        ->toHaveKey('wms_onlineresource')
        ->and($this->introspector->metadata()['wms_onlineresource'])
        ->toContain('mapserver/wms');
});

it('classes() entries on test_layer expose null expression and null scales (no rules)', function () {
    $class = $this->introspector->classes('test_layer')->first();

    expect($class->expression)->toBeNull()
        ->and($class->minScaleDenom)->toBeNull()
        ->and($class->maxScaleDenom)->toBeNull();
});

it('LayerManager::find returns null for unknown name on the test fixture', function () {
    expect($this->manager->find('missing_layer'))->toBeNull();
});

it('LayerInfo::numClasses for the test fixture matches classes().count()', function () {
    expect($this->manager->findOrFail('test_layer')->numClasses)
        ->toBe($this->introspector->classes('test_layer')->count());
});
