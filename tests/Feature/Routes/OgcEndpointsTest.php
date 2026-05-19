<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapServerController;
use OfflineAgency\LaravelMapserver\Http\Middleware\ValidateOgcRequest;

beforeEach(function () {
    // Manually register OGC routes for testing (since config is false by default)
    Route::prefix('mapserver')
        ->group(function () {
            Route::match(['GET', 'POST'], '/wms', [MapServerController::class, 'wms'])
                ->middleware(ValidateOgcRequest::class)
                ->name('mapserver.wms.test');

            Route::match(['GET', 'POST'], '/wfs', [MapServerController::class, 'wfs'])
                ->middleware(ValidateOgcRequest::class)
                ->name('mapserver.wfs.test');
        });
});

it('returns 400 when SERVICE parameter is missing on wms', function () {
    $response = $this->get('/mapserver/wms?REQUEST=GetCapabilities');

    $response->assertStatus(400)
        ->assertHeader('Content-Type', 'application/xml');
});

it('returns 400 when SERVICE parameter is invalid on wms', function () {
    $response = $this->get('/mapserver/wms?SERVICE=INVALID&REQUEST=GetCapabilities');

    $response->assertStatus(400);
});

it('returns 400 when SERVICE parameter is missing on wfs', function () {
    $response = $this->get('/mapserver/wfs?REQUEST=GetCapabilities');

    $response->assertStatus(400);
});

it('accepts valid WMS SERVICE parameter', function () {
    $response = $this->get('/mapserver/wms?SERVICE=WMS&REQUEST=GetCapabilities');

    // Should pass middleware (may fail at handler level if mapscript not loaded, but not 400)
    expect($response->getStatusCode())->not->toBe(400);
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('returns 400 when SERVICE parameter is invalid on wfs', function () {
    $response = $this->get('/mapserver/wfs?SERVICE=WCS&REQUEST=GetCapabilities');

    $response->assertStatus(400)
        ->assertHeader('Content-Type', 'application/xml');
});

it('rejects lowercase invalid SERVICE values', function () {
    $response = $this->get('/mapserver/wms?SERVICE=foo&REQUEST=GetCapabilities');

    $response->assertStatus(400);
});

it('emits a ServiceExceptionReport body on 400', function () {
    $response = $this->get('/mapserver/wms');

    expect($response->getContent())
        ->toContain('<?xml')
        ->toContain('<ServiceExceptionReport>')
        ->toContain('<ServiceException>');
});

it('accepts WFS SERVICE through the middleware', function () {
    $response = $this->get('/mapserver/wfs?SERVICE=WFS&REQUEST=GetCapabilities');

    // Middleware lets WFS through — downstream handler may still error without mapscript
    expect($response->getStatusCode())->not->toBe(400);
})->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded'
);

it('400 response body uses application/xml content type', function () {
    $response = $this->get('/mapserver/wms');

    $response->assertHeader('Content-Type', 'application/xml');
});

it('the WMS endpoint accepts POST when middleware validates SERVICE', function () {
    $response = $this->post('/mapserver/wms?SERVICE=WMS&REQUEST=GetCapabilities');

    expect($response->getStatusCode())->not->toBe(400);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('rejects whitespace-only SERVICE value with a 400', function () {
    $response = $this->get('/mapserver/wms?SERVICE=%20');

    $response->assertStatus(400);
});
