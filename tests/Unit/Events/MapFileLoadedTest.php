<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Events\MapFileLoaded;

it('carries the mapfile path', function () {
    $event = new MapFileLoaded('/tmp/example.map');

    expect($event->path)->toBe('/tmp/example.map');
});

it('preserves an empty path string', function () {
    $event = new MapFileLoaded('');

    expect($event->path)->toBe('');
});

it('is dispatchable via the Dispatchable trait', function () {
    Event::fake();

    MapFileLoaded::dispatch('/a.map');

    Event::assertDispatched(
        MapFileLoaded::class,
        fn (MapFileLoaded $event) => $event->path === '/a.map',
    );
});
