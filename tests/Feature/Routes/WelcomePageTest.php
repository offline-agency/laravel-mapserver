<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapServerController;

beforeEach(function () {
    Route::prefix('mapserver')
        ->group(function () {
            Route::get('/', [MapServerController::class, 'welcome'])
                ->name('mapserver.welcome.test');
        });
});

it('returns 200 on GET request', function () {
    $this->get('/mapserver')
        ->assertStatus(200);
});

it('returns HTML content type', function () {
    $this->get('/mapserver')
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
});

it('displays the package name', function () {
    $this->get('/mapserver')
        ->assertSee('offline-agency/laravel-mapserver');
});

it('displays the package description', function () {
    $this->get('/mapserver')
        ->assertSee('Modern Laravel integration for MapServer SWIG MapScript API');
});

it('displays the MapScript extension status', function () {
    $response = $this->get('/mapserver');

    $response->assertSee('MapScript Extension');

    if (extension_loaded('mapscript')) {
        $response->assertSee('Loaded');
    } else {
        $response->assertSee('Not Loaded');
    }
});

it('displays the PHP version', function () {
    $this->get('/mapserver')
        ->assertSee(PHP_VERSION);
});

it('displays available endpoints', function () {
    $this->get('/mapserver')
        ->assertSee('/mapserver/wms')
        ->assertSee('/mapserver/wfs')
        ->assertSee('/mapserver/map')
        ->assertSee('/mapserver/legend');
});

it('displays configured map connections', function () {
    $this->get('/mapserver')
        ->assertSee('main');
});

it('displays default connection name', function () {
    $this->get('/mapserver')
        ->assertSee('main');
});

it('adapts endpoints to custom prefix', function () {
    config(['mapserver.ogc.prefix' => 'gis']);

    Route::prefix('gis')
        ->group(function () {
            Route::get('/', [MapServerController::class, 'welcome'])
                ->name('mapserver.welcome.custom');
        });

    $this->get('/gis')
        ->assertStatus(200)
        ->assertSee('/gis/wms')
        ->assertSee('/gis/wfs');
});

it('shows the Debug On badge when debug mode is enabled', function () {
    config()->set('mapserver.debug', true);

    $this->get('/mapserver')
        ->assertStatus(200)
        ->assertSee('Debug On')
        ->assertSee('Enabled');
});

it('shows debug as disabled by default', function () {
    config()->set('mapserver.debug', false);

    $this->get('/mapserver')
        ->assertStatus(200)
        ->assertSee('Disabled')
        ->assertDontSee('Debug On');
});

it('lists every configured connection name on the welcome page', function () {
    config()->set('mapserver.maps', [
        'primary' => ['mapfile' => '/m/p.map'],
        'cadastre' => ['mapfile' => '/m/c.map'],
        'orthophoto' => ['mapfile' => '/m/o.map'],
    ]);

    $response = $this->get('/mapserver');

    $response->assertStatus(200)
        ->assertSee('primary')
        ->assertSee('cadastre')
        ->assertSee('orthophoto');
});

it('displays all four endpoint URIs as a complete set', function () {
    $response = $this->get('/mapserver');

    foreach (['/mapserver/wms', '/mapserver/wfs', '/mapserver/map', '/mapserver/legend'] as $uri) {
        $response->assertSee($uri);
    }
});

it('renders separate GET and POST method badges for WMS and WFS', function () {
    $response = $this->get('/mapserver');

    // The view splits "GET / POST" into two badges, so both labels appear independently.
    $response->assertSee('>GET<', false)
        ->assertSee('>POST<', false);
});

it('renders a non-empty HTML body', function () {
    $response = $this->get('/mapserver');

    expect((string) $response->getContent())->not->toBe('')
        ->toContain('<!DOCTYPE html');
});

it('shows the PHP version constant', function () {
    $this->get('/mapserver')->assertSee(PHP_VERSION);
});

it('reflects multiple custom prefixes in endpoint URIs', function () {
    config(['mapserver.ogc.prefix' => 'maps/v2']);

    Route::prefix('maps/v2')
        ->group(function () {
            Route::get('/', [MapServerController::class, 'welcome'])
                ->name('mapserver.welcome.v2');
        });

    $this->get('/maps/v2')
        ->assertStatus(200)
        ->assertSee('/maps/v2/wms')
        ->assertSee('/maps/v2/wfs')
        ->assertSee('/maps/v2/map')
        ->assertSee('/maps/v2/legend');
});
