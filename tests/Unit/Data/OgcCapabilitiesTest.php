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

it('preserves the version string verbatim', function (string $version) {
    $caps = new OgcCapabilities(OgcService::Wms, $version, '<x/>');

    expect($caps->version)->toBe($version);
})->with(['1.0.0', '1.1.0', '1.1.1', '1.3.0', '2.0.0']);

it('response status is always 200', function (string $xml) {
    $caps = new OgcCapabilities(OgcService::Wms, '1.3.0', $xml);

    expect($caps->toResponse()->getStatusCode())->toBe(200);
})->with([
    '',
    '<x/>',
    '<Capabilities xmlns="http://www.opengis.net/wms"/>',
]);

it('response content-type is fixed at application/xml', function () {
    $caps = new OgcCapabilities(OgcService::Wfs, '2.0.0', '<wfs:WFS_Capabilities/>');

    expect($caps->toResponse()->headers->get('Content-Type'))->toBe('application/xml');
});
