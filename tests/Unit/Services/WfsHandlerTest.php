<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;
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

it('dispatches OgcRequestHandled on success with successful=true', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->service === OgcService::Wfs
            && $event->request === 'GETCAPABILITIES'
            && $event->successful === true,
    );
});

it('service() reports Wfs regardless of any request handling', function () {
    expect($this->handler->service())->toBe(OgcService::Wfs);
});

it('upper-cases the REQUEST query parameter when dispatching the event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'getcapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETCAPABILITIES',
    );
});

it('records a non-negative duration in the OgcRequestHandled event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->durationMs >= 0.0,
    );
});

it('returns a 200 status with non-empty body for GetCapabilities', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '2.0.0',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->not->toBeEmpty();
});

it('handles a DescribeFeatureType request when the layer exists', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'DescribeFeatureType',
        'VERSION' => '1.1.0',
        'TYPENAME' => 'countries',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200);
});

it('dispatches an empty REQUEST string when the parameter is missing', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // missing REQUEST may bubble up
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === '',
    );
});

it('still dispatches the event when an unknown REQUEST is provided', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'NonsenseRequest',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // expected
    }

    Event::assertDispatched(OgcRequestHandled::class);
});

it('handles repeated GetCapabilities calls without state leakage', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $first = $this->handler->handleRequest($request);
    $second = $this->handler->handleRequest($request);

    expect($first->getStatusCode())->toBe(200)
        ->and($second->getStatusCode())->toBe(200);
});

it('dispatches exactly one OgcRequestHandled event per handleRequest call', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatchedTimes(OgcRequestHandled::class, 1);
});

it('records GETFEATURE as a properly upper-cased REQUEST in the dispatched event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetFeature',
        'VERSION' => '2.0.0',
        'TYPENAMES' => 'countries',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // GetFeature may fail; we only care about the event payload
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETFEATURE',
    );
});

it('service() returns the same enum value on repeated calls', function () {
    expect($this->handler->service())->toBe($this->handler->service())
        ->and($this->handler->service())->toBe(OgcService::Wfs);
});

it('a successful call followed by a failing call still resets buffers', function () {
    $ok = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);
    $bad = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'BogusRequest',
    ]);

    $this->handler->handleRequest($ok);

    try {
        $this->handler->handleRequest($bad);
    } catch (Throwable) {
        // ignored
    }

    $response = $this->handler->handleRequest($ok);
    expect($response->getStatusCode())->toBe(200);
});

it('content-type header is non-empty for every GetCapabilities response', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->headers->get('Content-Type'))->toBeString()->not->toBeEmpty();
});

it('records LISTSTOREDQUERIES as a properly upper-cased REQUEST in the dispatched event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'ListStoredQueries',
        'VERSION' => '2.0.0',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // ignored
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'LISTSTOREDQUERIES',
    );
});

it('records DESCRIBESTOREDQUERIES as a properly upper-cased REQUEST in the dispatched event', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'DescribeStoredQueries',
        'VERSION' => '2.0.0',
    ]);

    try {
        $this->handler->handleRequest($request);
    } catch (Throwable) {
        // ignored
    }

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'DESCRIBESTOREDQUERIES',
    );
});

it('handles a POST GetCapabilities request', function () {
    $request = Request::create('/wfs', 'POST', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $response = $this->handler->handleRequest($request);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBeString()->not->toBeEmpty();
});

it('dispatches the event even on a POST request', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'POST', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->service === OgcService::Wfs,
    );
});

it('preserves a mixed-case REQUEST verbatim within the dispatched event after upper-casing', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GeTcApAbIlItIeS',
    ]);

    $this->handler->handleRequest($request);

    Event::assertDispatched(
        OgcRequestHandled::class,
        fn (OgcRequestHandled $event): bool => $event->request === 'GETCAPABILITIES',
    );
});

it('handleRequest returns a body that contains the WFS title metadata in GetCapabilities', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '2.0.0',
    ]);

    expect($this->handler->handleRequest($request)->getContent())
        ->toContain('WFS Test Service');
});

it('handleRequest returns a body that lists the configured feature type in GetCapabilities', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '2.0.0',
    ]);

    expect($this->handler->handleRequest($request)->getContent())
        ->toContain('countries');
});

it('successful handleRequest does not leak msIO state to the next call', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
    ]);

    $first = $this->handler->handleRequest($request)->getContent();
    $second = $this->handler->handleRequest($request)->getContent();

    expect($first)->toBe($second);
});

it('marks OgcRequestHandled with successful=false when dispatch fails on a bogus REQUEST', function () {
    Event::fake([OgcRequestHandled::class]);

    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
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

it('returns content-type with xml or text affinity for capabilities responses', function () {
    $request = Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS',
        'REQUEST' => 'GetCapabilities',
        'VERSION' => '2.0.0',
    ]);

    $response = $this->handler->handleRequest($request);
    $contentType = strtolower((string) $response->headers->get('Content-Type'));

    expect($contentType)->toMatch('/xml|text|wfs/');
});
