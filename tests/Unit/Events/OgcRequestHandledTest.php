<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;

it('carries the OGC service, request name and duration', function () {
    $event = new OgcRequestHandled(OgcService::Wms, 'GETCAPABILITIES', 12.5);

    expect($event->service)->toBe(OgcService::Wms)
        ->and($event->request)->toBe('GETCAPABILITIES')
        ->and($event->durationMs)->toBe(12.5)
        ->and($event->successful)->toBeTrue();
});

it('records failure when explicitly marked', function () {
    $event = new OgcRequestHandled(OgcService::Wfs, 'GETMAP', 8.0, successful: false);

    expect($event->successful)->toBeFalse();
});

it('defaults the successful flag to true', function () {
    $event = new OgcRequestHandled(OgcService::Wms, 'GETCAPABILITIES', 0.0);

    expect($event->successful)->toBeTrue();
});

it('keeps the request name verbatim — no normalisation', function () {
    $event = new OgcRequestHandled(OgcService::Wms, 'GetCapabilities', 1.0);

    expect($event->request)->toBe('GetCapabilities');
});

it('preserves zero and negative durations as-is', function (float $duration) {
    $event = new OgcRequestHandled(OgcService::Wfs, 'PING', $duration);

    expect($event->durationMs)->toBe($duration);
})->with([0.0, -1.0, 0.5]);

it('is dispatchable via the Dispatchable trait', function () {
    Event::fake();

    OgcRequestHandled::dispatch(OgcService::Wms, 'GETMAP', 5.0, true);

    Event::assertDispatched(OgcRequestHandled::class);
});
