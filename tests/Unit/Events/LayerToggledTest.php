<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Events\LayerToggled;

it('carries the layers and the action', function () {
    $event = new LayerToggled(['roads', 'rivers'], 'enable');

    expect($event->layers)->toBe(['roads', 'rivers'])
        ->and($event->action)->toBe('enable');
});

it('accepts an empty layer array', function () {
    $event = new LayerToggled([], 'disable');

    expect($event->layers)->toBe([])
        ->and($event->action)->toBe('disable');
});

it('is dispatchable via the Dispatchable trait', function () {
    Event::fake();

    LayerToggled::dispatch(['roads'], 'enable');

    Event::assertDispatched(
        LayerToggled::class,
        fn (LayerToggled $event) => $event->layers === ['roads'] && $event->action === 'enable',
    );
});

it('preserves the layer array order', function () {
    $event = new LayerToggled(['c', 'a', 'b'], 'enable');

    expect($event->layers)->toBe(['c', 'a', 'b']);
});
