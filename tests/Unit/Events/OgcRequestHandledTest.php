<?php

declare(strict_types=1);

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
