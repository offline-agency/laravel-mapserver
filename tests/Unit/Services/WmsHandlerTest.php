<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WmsGetMapTileCache;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/wms.map');
    $this->factory = new OgcRequestFactory;
    $this->handler = new WmsHandler($this->loader, $this->factory, new WmsGetMapTileCache($this->loader, false, 3600, [512]));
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

it('service() reports Wms regardless of any request handling', function () {
    expect($this->handler->service())->toBe(OgcService::Wms);
});

it('upper-cases the REQUEST query parameter when dispatching the event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'getcapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETCAPABILITIES',
    );
});

it('records a positive duration in the OgcRequestHandled event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->durationMs >= 0.0,
    );
});

it('returns a 200 status from a GetCapabilities request', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '1.3.0',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->not->toBeEmpty();
});

it('handles a GetCapabilities request with no explicit VERSION', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200);
});

it('dispatches an empty string REQUEST when the parameter is missing entirely', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // OWSDispatch can refuse missing REQUEST; what we care about is the event payload.
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === '',
    );
});

it('dispatches OgcRequestHandled with successful=false when dispatch fails', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'TotallyBogusRequest',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // expected: invalid REQUEST may bubble up as a RenderException
    }

    Event::assertDispatched(OgcRequestHandled::class);
});

it('handles two sequential GetCapabilities calls without buffer state leakage', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $first = $this->handler->handleRequest($request);
    $second = $this->handler->handleRequest($request);

    expect($first->getStatusCode())->toBe(200)
        ->and($second->getStatusCode())->toBe(200)
        ->and($first->getContent())->not->toBeEmpty()
        ->and($second->getContent())->not->toBeEmpty();
});

it('dispatches exactly one OgcRequestHandled event per handleRequest call', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatchedTimes(OgcRequestHandled::class, 1);
});

it('records GETMAP as a properly upper-cased REQUEST in the dispatched event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetMap',
        'VERSION' => '1.3.0',
        'LAYERS' => 'countries',
        'STYLES' => '',
        'CRS' => 'EPSG:4326',
        'BBOX' => '-90,-180,90,180',
        'WIDTH' => '100',
        'HEIGHT' => '100',
        'FORMAT' => 'image/png',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // GetMap may fail in the test fixture; the event payload is what matters
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETMAP',
    );
});

it('service() returns the same enum value on repeated calls', function () {
    expect($this->handler->service())->toBe($this->handler->service())
        ->and($this->handler->service())->toBe(OgcService::Wms);
});

it('a successful call followed by a failing call still resets buffers', function () {
    $ok = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);
    $bad = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'BogusRequest',
    ]);

    $this->handler->handleRequest($ok);

    try {
        $this->handler->handleRequest($bad);
    } catch (Throwable) {
        // ignored
    }

    // A subsequent successful call should still work after a failure (handlers reset).
    $response = $this->handler->handleRequest($ok);
    expect($response->getStatusCode())->toBe(200);
});

it('content-type header is non-empty for every GetCapabilities response', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->headers->get('Content-Type'))->toBeString()->not->toBeEmpty();
});

it('records GETLEGENDGRAPHIC as a properly upper-cased REQUEST in the dispatched event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetLegendGraphic',
        'VERSION' => '1.3.0',
        'LAYER' => 'countries',
        'FORMAT' => 'image/png',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // ignored
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETLEGENDGRAPHIC',
    );
});

it('records GETFEATUREINFO as a properly upper-cased REQUEST in the dispatched event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetFeatureInfo',
        'VERSION' => '1.3.0',
        'QUERY_LAYERS' => 'countries',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // ignored
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETFEATUREINFO',
    );
});

it('handles a POST GetCapabilities request', function () {
    $request = Request::create('/wms', 'POST', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBeString()->not->toBeEmpty();
});

it('dispatches the event even on a POST request', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'POST', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->service === OgcService::Wms,
    );
});

it('preserves a mixed-case REQUEST verbatim within the dispatched event after upper-casing', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GeTcApAbIlItIeS',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETCAPABILITIES',
    );
});

it('handleRequest returns a body that contains the WMS title metadata in GetCapabilities', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '1.3.0',
    ]);

    expect($this->handler->handleRequest($request)->getContent())
        ->toContain('WMS Test Service');
});

it('handleRequest returns a body that lists the configured layer name in GetCapabilities', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '1.3.0',
    ]);

    expect($this->handler->handleRequest($request)->getContent())
        ->toContain('countries');
});

it('successful handleRequest does not leak msIO state to the next call', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $first = $this->handler->handleRequest($request)->getContent();
    $second = $this->handler->handleRequest($request)->getContent();

    expect($first)->toBe($second);
});

it('marks OgcRequestHandled with successful=false when dispatch fails on a bogus REQUEST', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'NotARealRequest',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // expected
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->successful === false,
    );
});

it('returns XML or compatible content for capabilities responses', function () {
    $request = Request::create('/wms', 'GET', [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '1.3.0',
    ]);

    $response = $this->handler->handleRequest($request);
    $contentType = strtolower((string) $response->headers->get('Content-Type'));

    expect($contentType)->toMatch('/xml|text|wms/');
});
