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

it('preserves an empty XML body', function () {
    $response = (new OgcCapabilities(OgcService::Wms, '1.3.0', ''))->toResponse();

    expect($response->getStatusCode())->toBe(200)
        ->and((string) $response->getContent())->toBe('');
});

it('preserves a multi-kilobyte XML payload verbatim', function () {
    $payload = '<root>'.str_repeat('<node attr="x"/>', 1000).'</root>';
    $caps = new OgcCapabilities(OgcService::Wms, '1.3.0', $payload);

    expect((string) $caps->toResponse()->getContent())->toBe($payload);
});

it('round-trips both supported services', function (OgcService $service) {
    $caps = new OgcCapabilities($service, '1.0', '<x/>');

    expect($caps->service)->toBe($service);
})->with([OgcService::Wms, OgcService::Wfs]);
