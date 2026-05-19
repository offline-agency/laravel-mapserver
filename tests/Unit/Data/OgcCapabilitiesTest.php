<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\OgcCapabilities;
use OfflineAgency\LaravelMapserver\Enums\OgcService;

it('exposes service, version and xml', function () {
    $caps = new OgcCapabilities(OgcService::Wms, '1.3.0', '<Capabilities/>');

    expect($caps->service)->toBe(OgcService::Wms)
        ->and($caps->version)->toBe('1.3.0')
        ->and($caps->xml)->toBe('<Capabilities/>');
});

it('builds an XML response', function () {
    $caps = new OgcCapabilities(OgcService::Wfs, '2.0.0', '<Capabilities/>');
    $response = $caps->toResponse();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBe('application/xml')
        ->and((string) $response->getContent())->toBe('<Capabilities/>');
});
