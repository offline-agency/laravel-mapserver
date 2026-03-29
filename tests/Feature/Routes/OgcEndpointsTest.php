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
