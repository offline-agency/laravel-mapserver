<?php

declare(strict_types=1);

it('returns 400 when SERVICE parameter is missing on wms', function () {
    $response = $this->get('/mapserver/wms?REQUEST=GetCapabilities');

    $response->assertStatus(400)
        ->assertHeader('Content-Type', 'application/xml');
})->skip(
    fn () => ! config('mapserver.ogc.enabled', false),
    'OGC endpoints not enabled'
);

it('returns 400 when SERVICE parameter is invalid on wms', function () {
    $response = $this->get('/mapserver/wms?SERVICE=INVALID&REQUEST=GetCapabilities');

    $response->assertStatus(400);
})->skip(
    fn () => ! config('mapserver.ogc.enabled', false),
    'OGC endpoints not enabled'
);

it('returns 400 when SERVICE parameter is missing on wfs', function () {
    $response = $this->get('/mapserver/wfs?REQUEST=GetCapabilities');

    $response->assertStatus(400);
})->skip(
    fn () => ! config('mapserver.ogc.enabled', false),
    'OGC endpoints not enabled'
);
