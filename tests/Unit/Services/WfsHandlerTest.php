<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/wms.map');
    $this->factory = new OgcRequestFactory;
    $this->handler = new WfsHandler($this->loader, $this->factory);
});

it('handles a GetCapabilities request', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '2.0.0',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->not->toBeEmpty();
});

it('returns a response with content-type header', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->headers->get('Content-Type'))->not->toBeEmpty();
});
