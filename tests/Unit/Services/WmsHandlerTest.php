<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/wms.map');
    $this->factory = new OgcRequestFactory;
    $this->handler = new WmsHandler($this->loader, $this->factory);
});

it('handles a GetCapabilities request', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '1.3.0',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('xml');
});

it('returns a response with content-type header', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->headers->get('Content-Type'))->not->toBeEmpty();
});

it('dispatches OgcRequestHandled on success with successful=true', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->service === OgcService::Wms
            && $event->request === 'GETCAPABILITIES'
            && $event->successful === true,
    );
});
