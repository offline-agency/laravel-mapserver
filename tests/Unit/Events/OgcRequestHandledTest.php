<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;

it('carries the OGC service, request name and duration', function () {
    $event = new OgcRequestHandled(OgcService::Wms, 'GETCAPABILITIES', 12.5);

    expect($event->service)->toBe(OgcService::Wms)
        ->and($event->request)->toBe('GETCAPABILITIES')
        ->and($event->durationMs)->toBe(12.5);
});
