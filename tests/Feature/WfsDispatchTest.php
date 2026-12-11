<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;

/*
 * WfsHandler declared resolveLoader() twice (v0.0.7: a merge kept both copies), which is a compile-time fatal:
 * the class could not load, so no WFS request could be served and the test suite could not start.
 */
beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../Fixtures/wms.map');
    $this->handler = new WfsHandler($this->loader, new OgcRequestFactory);
});

it('serves WFS GetCapabilities through the handler', function () {
    $response = $this->handler->handleRequest(Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS', 'REQUEST' => 'GetCapabilities', 'VERSION' => '2.0.0',
    ]));

    expect($response->getStatusCode())->toBe(200)
        ->and((string) $response->getContent())->toContain('WFS_Capabilities');
});

it('serves WFS GetFeature through the handler', function () {
    $loader = new MapFileLoader;
    $loader->load(__DIR__.'/../Fixtures/wfs-features.map');
    $handler = new WfsHandler($loader, new OgcRequestFactory);

    $response = $handler->handleRequest(Request::create('/wfs', 'GET', [
        'SERVICE' => 'WFS', 'VERSION' => '1.1.0', 'REQUEST' => 'GetFeature', 'TYPENAME' => 'points',
    ]));

    $body = (string) $response->getContent();

    expect($response->getStatusCode())->toBe(200)
        ->and($body)->toContain('FeatureCollection')
        ->and($body)->toContain('points')
        ->and(substr_count($body, '<gml:featureMember>'))->toBe(2);
});

it('serves a mapfile named by map= from inside the mapfile root, and falls back to the default loader outside it', function () {
    $handler = new WfsHandler($this->loader, new OgcRequestFactory, (string) realpath(__DIR__.'/../Fixtures'));
    $named = realpath(__DIR__.'/../Fixtures/wfs-features.map');

    $inside = $handler->handleRequest(Request::create('/wfs', 'GET', [
        'map' => $named, 'SERVICE' => 'WFS', 'VERSION' => '1.1.0', 'REQUEST' => 'GetFeature', 'TYPENAME' => 'points',
    ]));
    // /etc/hosts does not end in .map and is outside the root: the default loader (wms.map, no "points" layer) answers
    $outside = $handler->handleRequest(Request::create('/wfs', 'GET', [
        'map' => '/etc/hosts', 'SERVICE' => 'WFS', 'REQUEST' => 'GetCapabilities',
    ]));

    expect((string) $inside->getContent())->toContain('FeatureCollection')
        ->and((string) $outside->getContent())->toContain('WFS_Capabilities')
        ->and((string) $outside->getContent())->not->toContain('points');
});

it('receives the mapfile root from mapserver.paths.mapfile_root through the container', function () {
    config([
        'mapserver.paths.mapfile_root' => realpath(__DIR__.'/../Fixtures'),
        'mapserver.maps.main.mapfile' => realpath(__DIR__.'/../Fixtures/wms.map'),
    ]);

    $response = app(WfsHandler::class)->handleRequest(Request::create('/wfs', 'GET', [
        'map' => realpath(__DIR__.'/../Fixtures/wfs-features.map'),
        'SERVICE' => 'WFS', 'VERSION' => '1.1.0', 'REQUEST' => 'GetFeature', 'TYPENAME' => 'points',
    ]));

    expect((string) $response->getContent())->toContain('FeatureCollection');
});
