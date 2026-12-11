<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapServerController;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;

beforeEach(function () {
    config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../Fixtures/render.map')]);

    // The same actions routes/mapserver.php maps when mapserver.ogc.enabled is on.
    Route::get('/mapserver/map', [MapServerController::class, 'map']);
    Route::get('/mapserver/legend', [MapServerController::class, 'legend']);
});

it('serves the rendered default map on the map route', function () {
    $response = $this->get('/mapserver/map')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $png = Png::decode((string) $response->getContent());

    expect([$png->width, $png->height])->toBe([64, 48])
        ->and($png->rgb(8, 24))->toBe([255, 0, 0]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('serves the legend of the default map on the legend route', function () {
    $response = $this->get('/mapserver/legend')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $png = Png::decode((string) $response->getContent());

    expect($png->width)->toBeGreaterThan(0)
        ->and($png->height)->toBeGreaterThan(0);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
