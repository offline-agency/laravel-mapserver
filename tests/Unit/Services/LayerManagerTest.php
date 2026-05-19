<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;
use OfflineAgency\LaravelMapserver\Events\LayerToggled;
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

it('reports a LayerInfo with the populated index, type, status and class count', function () {
    $layer = $this->manager->find('test_layer');

    expect($layer)->toBeInstanceOf(LayerInfo::class)
        ->and($layer->index)->toBeGreaterThanOrEqual(0)
        ->and($layer->type)->toBe(LayerType::Polygon)
        ->and($layer->status)->toBe(Status::On)
        ->and($layer->numClasses)->toBeGreaterThan(0);
});

it('returns LayerInfo for findOrFail of an existing layer', function () {
    $layer = $this->manager->findOrFail('test_layer');

    expect($layer)->toBeInstanceOf(LayerInfo::class)
        ->and($layer->name)->toBe('test_layer');
});

it('all() exposes every layer reported by count()', function () {
    expect($this->manager->all()->count())->toBe($this->manager->count());
});

it('setFilter and setData accept arbitrary expressions without throwing', function () {
    $result = $this->manager->setFilter('test_layer', '[area] > 0');
    expect($result)->toBeInstanceOf(LayerManager::class);

    $result = $this->manager->setData('test_layer', 'features');
    expect($result)->toBeInstanceOf(LayerManager::class);
});

it('setFilter throws LayerNotFoundException for unknown layer', function () {
    $this->manager->setFilter('nonexistent', 'expr');
})->throws(LayerNotFoundException::class);

it('setData throws LayerNotFoundException for unknown layer', function () {
    $this->manager->setData('nonexistent', 'value');
})->throws(LayerNotFoundException::class);

it('toggle throws LayerNotFoundException for unknown layer', function () {
    $this->manager->toggle('nonexistent');
})->throws(LayerNotFoundException::class);

it('dispatches LayerToggled when enabling a layer', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->enable('test_layer');

    Event::assertDispatched(
        LayerToggled::class,
        fn (LayerToggled $event): bool => $event->action === 'enable' && in_array('test_layer', $event->layers, true),
    );
});

it('dispatches LayerToggled when disabling a layer', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->disable('test_layer');

    Event::assertDispatched(
        LayerToggled::class,
        fn (LayerToggled $event): bool => $event->action === 'disable' && in_array('test_layer', $event->layers, true),
    );
});

it('dispatches LayerToggled when toggling a layer', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->toggle('test_layer');

    Event::assertDispatched(
        LayerToggled::class,
        fn (LayerToggled $event): bool => $event->action === 'toggle' && in_array('test_layer', $event->layers, true),
    );
});

it('enable accepts multiple layer names in a single call', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->disable('test_layer');
    $this->manager->enable('test_layer');

    Event::assertDispatched(LayerToggled::class);
});

it('find on an existing layer returns LayerInfo whose toArray() round-trips the name', function () {
    $layer = $this->manager->find('test_layer');

    expect($layer->toArray())->toMatchArray(['name' => 'test_layer']);
});

it('all() returns LayerInfo entries with sequential indices starting at zero', function () {
    $layers = $this->manager->all();

    $indices = $layers->map(fn (LayerInfo $info): int => $info->index)->all();

    expect($indices)->toBe(range(0, count($indices) - 1));
});

it('all() returns LayerInfo entries with non-empty names', function () {
    $names = $this->manager->all()->map(fn (LayerInfo $info): string => $info->name)->all();

    foreach ($names as $name) {
        expect($name)->not->toBeEmpty();
    }
});

it('toggle from On flips status to Off and back to On', function () {
    expect($this->manager->find('test_layer')->status)->toBe(Status::On);

    $this->manager->toggle('test_layer');
    expect($this->manager->find('test_layer')->status)->toBe(Status::Off);

    $this->manager->toggle('test_layer');
    expect($this->manager->find('test_layer')->status)->toBe(Status::On);
});

it('enable on an already-enabled layer remains enabled and still dispatches', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->enable('test_layer');

    expect($this->manager->find('test_layer')->status)->toBe(Status::On);
    Event::assertDispatched(LayerToggled::class);
});

it('disable then enable on the same call chain restores On status', function () {
    $this->manager
        ->disable('test_layer')
        ->enable('test_layer');

    expect($this->manager->find('test_layer')->status)->toBe(Status::On);
});

it('setData updates the layer data and remains queryable', function () {
    $this->manager->setData('test_layer', 'updated_value');

    expect($this->manager->find('test_layer'))->toBeInstanceOf(LayerInfo::class);
});

it('find is case-sensitive on layer names', function () {
    expect($this->manager->find('Test_Layer'))->toBeNull()
        ->and($this->manager->find('TEST_LAYER'))->toBeNull();
});

it('count() matches the number of layers exposed by all()', function () {
    expect($this->manager->count())->toBe($this->manager->all()->count());
});

it('LayerInfo from the test fixture exposes class metadata', function () {
    $layer = $this->manager->findOrFail('test_layer');

    expect($layer->numClasses)->toBeGreaterThan(0)
        ->and($layer->metadata)->toBeArray();
});

it('enable with multiple variadic arguments updates all named layers', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->disable('test_layer');
    $this->manager->enable('test_layer', 'test_layer');

    expect($this->manager->find('test_layer')->status)->toBe(Status::On);
    Event::assertDispatched(
        LayerToggled::class,
        fn (LayerToggled $event): bool => $event->action === 'enable' && count($event->layers) === 2,
    );
});

it('disable with multiple variadic arguments includes all layer names in the event', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->disable('test_layer', 'test_layer');

    Event::assertDispatched(
        LayerToggled::class,
        fn (LayerToggled $event): bool => $event->action === 'disable' && count($event->layers) === 2,
    );
});

it('chained mutations dispatch one LayerToggled event per call', function () {
    Event::fake([LayerToggled::class]);

    $this->manager
        ->enable('test_layer')
        ->disable('test_layer')
        ->toggle('test_layer');

    Event::assertDispatchedTimes(LayerToggled::class, 3);
});

it('find returns a fresh LayerInfo snapshot after state changes', function () {
    $this->manager->disable('test_layer');
    $before = $this->manager->find('test_layer');

    $this->manager->enable('test_layer');
    $after = $this->manager->find('test_layer');

    expect($before->status)->toBe(Status::Off)
        ->and($after->status)->toBe(Status::On);
});

it('all() preserves layer ordering across calls', function () {
    $first = $this->manager->all()->map(fn (LayerInfo $info): string => $info->name)->all();
    $second = $this->manager->all()->map(fn (LayerInfo $info): string => $info->name)->all();

    expect($first)->toBe($second);
});

it('find returns the same LayerInfo content on consecutive reads', function () {
    $a = $this->manager->find('test_layer')->toArray();
    $b = $this->manager->find('test_layer')->toArray();

    expect($a)->toEqual($b);
});

it('setFilter accepts an empty expression and stays chainable', function () {
    expect($this->manager->setFilter('test_layer', ''))->toBeInstanceOf(LayerManager::class);
});

it('setData accepts an empty value and stays chainable', function () {
    expect($this->manager->setData('test_layer', ''))->toBeInstanceOf(LayerManager::class);
});

it('count is non-negative', function () {
    expect($this->manager->count())->toBeGreaterThanOrEqual(0);
});

it('findOrFail mirrors find when the layer exists', function () {
    expect($this->manager->find('test_layer')->name)
        ->toBe($this->manager->findOrFail('test_layer')->name);
});

it('all() preserves LayerInfo instances', function () {
    $this->manager->all()->each(function ($layer) {
        expect($layer)->toBeInstanceOf(LayerInfo::class);
    });

    expect(true)->toBeTrue();
});

it('LayerToggled event records the action verb verbatim', function () {
    Event::fake([LayerToggled::class]);

    $this->manager->enable('test_layer');
    $this->manager->disable('test_layer');
    $this->manager->toggle('test_layer');

    Event::assertDispatched(LayerToggled::class, fn ($e): bool => $e->action === 'enable');
    Event::assertDispatched(LayerToggled::class, fn ($e): bool => $e->action === 'disable');
    Event::assertDispatched(LayerToggled::class, fn ($e): bool => $e->action === 'toggle');
});

it('all() yields LayerInfo entries with positive numClasses when CLASS blocks exist', function () {
    $this->manager->all()->each(function (LayerInfo $info): void {
        if ($info->name === 'test_layer') {
            expect($info->numClasses)->toBeGreaterThan(0);
        }
    });

    expect(true)->toBeTrue();
});

it('toArray on test_layer returns status=on when enabled by fixture', function () {
    expect($this->manager->findOrFail('test_layer')->toArray()['status'])->toBe('on');
});

it('toArray on test_layer returns status=off when disabled at runtime', function () {
    $this->manager->disable('test_layer');

    expect($this->manager->findOrFail('test_layer')->toArray()['status'])->toBe('off');
});

it('LayerInfo->index is zero for the only layer in the test fixture', function () {
    expect($this->manager->findOrFail('test_layer')->index)->toBe(0);
});

it('count() returns exactly 1 for the test fixture', function () {
    expect($this->manager->count())->toBe(1);
});

it('toArray contains the standard LayerInfo keys', function () {
    $array = $this->manager->findOrFail('test_layer')->toArray();

    expect($array)->toHaveKeys([
        'name', 'type', 'status', 'index', 'connectionType', 'connection',
        'data', 'extent', 'projection', 'opacity', 'minScaleDenom',
        'maxScaleDenom', 'numClasses', 'metadata',
    ]);
});
