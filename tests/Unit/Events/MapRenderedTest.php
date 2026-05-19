<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Events\MapRendered;

it('carries dimensions, extent, format and duration', function () {
    $bbox = new BoundingBox(0.0, 0.0, 10.0, 10.0);
    $event = new MapRendered(800, 600, $bbox, OutputFormatType::PNG, 42.5);

    expect($event->width)->toBe(800)
        ->and($event->height)->toBe(600)
        ->and($event->extent)->toBe($bbox)
        ->and($event->format)->toBe(OutputFormatType::PNG)
        ->and($event->durationMs)->toBe(42.5);
});

it('allows null extent and format', function () {
    $event = new MapRendered(100, 100, null, null, 1.0);

    expect($event->extent)->toBeNull()
        ->and($event->format)->toBeNull();
});

it('is dispatchable via the Dispatchable trait', function () {
    Event::fake();

    MapRendered::dispatch(800, 600, null, null, 2.5);

    Event::assertDispatched(
        MapRendered::class,
        fn (MapRendered $event) => $event->width === 800 && $event->height === 600 && $event->durationMs === 2.5,
    );
});

it('preserves zero dimensions and duration', function () {
    $event = new MapRendered(0, 0, null, null, 0.0);

    expect($event->width)->toBe(0)
        ->and($event->height)->toBe(0)
        ->and($event->durationMs)->toBe(0.0);
});
