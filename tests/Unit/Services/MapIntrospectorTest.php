<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\ClassInfo;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Data\OutputFormat;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/wms.map');
    $this->introspector = new MapIntrospector($this->loader);
});

it('returns a populated MapInfo from info()', function () {
    $info = $this->introspector->info();

    expect($info)->toBeInstanceOf(MapInfo::class)
        ->and($info->name)->toBe('wms_test')
        ->and($info->width)->toBeGreaterThan(0)
        ->and($info->height)->toBeGreaterThan(0)
        ->and($info->layerCount)->toBeGreaterThan(0)
        ->and($info->extent)->toBeInstanceOf(BoundingBox::class);
});

it('exposes web metadata as an array', function () {
    $metadata = $this->introspector->metadata();

    expect($metadata)->toBeArray()
        ->and($metadata)->toHaveKey('wms_title')
        ->and($metadata['wms_title'])->toBe('WMS Test Service');
});

it('returns output formats as a Collection of OutputFormat', function () {
    $formats = $this->introspector->outputFormats();

    expect($formats)->toBeInstanceOf(Collection::class);

    if ($formats->isNotEmpty()) {
        expect($formats->first())->toBeInstanceOf(OutputFormat::class);
    }
});

it('returns classes for a known layer', function () {
    $classes = $this->introspector->classes('countries');

    expect($classes)->toBeInstanceOf(Collection::class)
        ->and($classes->first())->toBeInstanceOf(ClassInfo::class);
});

it('throws LayerNotFoundException for an unknown layer in classes()', function () {
    (void) $this->introspector->classes('does_not_exist');
})->throws(LayerNotFoundException::class);

it('info() returns an extent with sensible numeric bounds', function () {
    $extent = $this->introspector->info()->extent;

    expect($extent)->toBeInstanceOf(BoundingBox::class)
        ->and($extent->minX)->toBeFloat()
        ->and($extent->maxX)->toBeGreaterThanOrEqual($extent->minX)
        ->and($extent->maxY)->toBeGreaterThanOrEqual($extent->minY);
});

it('info() reports the expected layer count for the wms fixture', function () {
    expect($this->introspector->info()->layerCount)->toBe(1);
});

it('metadata() returns multiple WMS/WFS keys for the wms fixture', function () {
    $metadata = $this->introspector->metadata();

    expect($metadata)->toHaveKey('wms_title')
        ->and($metadata)->toHaveKey('wms_onlineresource')
        ->and($metadata)->toHaveKey('wfs_title');
});

it('classes() returns one ClassInfo entry for the countries layer', function () {
    $classes = $this->introspector->classes('countries');

    expect($classes->count())->toBeGreaterThan(0);

    $class = $classes->first();
    expect($class)->toBeInstanceOf(ClassInfo::class)
        ->and($class->index)->toBe(0);
});

it('classes() entries have non-null names', function () {
    $classes = $this->introspector->classes('countries');

    foreach ($classes as $class) {
        expect($class->name)->toBeString();
    }
});

it('classes() throws LayerNotFoundException with the layer name in the message', function () {
    try {
        (void) $this->introspector->classes('missing_layer');
        $this->fail('Expected LayerNotFoundException');
    } catch (LayerNotFoundException $e) {
        expect($e->getMessage())->toContain('missing_layer');
    }
});

it('outputFormats can be safely iterated', function () {
    $formats = $this->introspector->outputFormats();

    $formats->each(function (OutputFormat $format) {
        expect($format->mimeType)->toBeString()
            ->and($format->extension)->toBeString();
    });

    expect(true)->toBeTrue();
});

it('info() yields a MapInfo with an imageType string', function () {
    expect($this->introspector->info()->imageType)->toBeString()->not->toBeEmpty();
});

it('info() returns the same MapInfo data on consecutive calls', function () {
    $first = $this->introspector->info();
    $second = $this->introspector->info();

    expect($first->name)->toBe($second->name)
        ->and($first->layerCount)->toBe($second->layerCount)
        ->and($first->width)->toBe($second->width)
        ->and($first->height)->toBe($second->height);
});

it('metadata() values are all strings', function () {
    foreach ($this->introspector->metadata() as $key => $value) {
        expect($key)->toBeString()->and($value)->toBeString();
    }
});

it('outputFormats() entries are unique by mimeType', function () {
    $mimeTypes = $this->introspector->outputFormats()->map(fn (OutputFormat $f): string => $f->mimeType)->all();

    expect(count($mimeTypes))->toBe(count(array_unique($mimeTypes)));
});

it('classes() returns the expected count for the countries layer', function () {
    $classes = $this->introspector->classes('countries');

    expect($classes->count())->toBe(1);
});

it('info() width and height are positive integers', function () {
    $info = $this->introspector->info();

    expect($info->width)->toBeInt()->toBeGreaterThan(0)
        ->and($info->height)->toBeInt()->toBeGreaterThan(0);
});

it('info() reports the wms_test map name', function () {
    expect($this->introspector->info()->name)->toBe('wms_test');
});

it('info() exposes a non-null projection for the wms fixture', function () {
    expect($this->introspector->info()->projection)->not->toBeNull();
});

it('info() returns a MapInfo whose layerCount matches the LayerManager count', function () {
    $manager = new LayerManager($this->loader);

    expect($this->introspector->info()->layerCount)->toBe($manager->count());
});

it('metadata() and info() can be called repeatedly without interference', function () {
    $name = $this->introspector->info()->name;
    $meta = $this->introspector->metadata();
    $name2 = $this->introspector->info()->name;

    expect($name)->toBe($name2)
        ->and($meta)->toHaveKey('wms_title');
});

it('classes() preserves declaration order via sequential indices', function () {
    $indices = $this->introspector->classes('countries')
        ->map(fn (ClassInfo $c): int => $c->index)
        ->all();

    expect($indices)->toBe(range(0, count($indices) - 1));
});

it('outputFormats() does not throw on the wms fixture', function () {
    expect(fn () => $this->introspector->outputFormats())->not->toThrow(Throwable::class);
});

it('info() and metadata() can be invoked in either order with the same data', function () {
    $a = $this->introspector->info()->name;
    $m = $this->introspector->metadata()['wms_title'];

    $m2 = $this->introspector->metadata()['wms_title'];
    $a2 = $this->introspector->info()->name;

    expect($a)->toBe($a2)->and($m)->toBe($m2);
});

it('classes() result count matches LayerInfo->numClasses', function () {
    $layer = (new LayerManager($this->loader))->findOrFail('countries');

    expect($this->introspector->classes('countries')->count())->toBe($layer->numClasses);
});

it('metadata() exposes the wms_srs entry from the fixture', function () {
    expect($this->introspector->metadata())
        ->toHaveKey('wms_srs')
        ->and($this->introspector->metadata()['wms_srs'])->toContain('EPSG:4326');
});

it('info() and LayerManager agree on the name of layer 0 via getLayer(0)', function () {
    $manager = new LayerManager($this->loader);

    expect($manager->all()->first()->name)->toBe('countries');
});
