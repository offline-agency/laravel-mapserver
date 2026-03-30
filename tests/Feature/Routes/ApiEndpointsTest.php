<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapApiController;

it('does not register api routes when disabled', function () {
    expect(Route::has('mapserver.api.maps.index'))->toBeFalse();
});

describe('with api enabled', function () {
    beforeEach(function () {
        Route::prefix('mapserver/api')
            ->group(function () {
                Route::get('/maps', [MapApiController::class, 'index'])
                    ->name('mapserver.api.maps.index');

                Route::get('/maps/{connection}', [MapApiController::class, 'show'])
                    ->name('mapserver.api.maps.show');

                Route::get('/maps/{connection}/metadata', [MapApiController::class, 'metadata'])
                    ->name('mapserver.api.maps.metadata');

                Route::get('/maps/{connection}/layers', [MapApiController::class, 'layers'])
                    ->name('mapserver.api.maps.layers');

                Route::get('/maps/{connection}/layers/{name}', [MapApiController::class, 'layer'])
                    ->name('mapserver.api.maps.layers.show');

                Route::patch('/maps/{connection}/layers/{name}', [MapApiController::class, 'updateLayer'])
                    ->name('mapserver.api.maps.layers.update');

                Route::get('/maps/{connection}/render', [MapApiController::class, 'render'])
                    ->name('mapserver.api.maps.render');

                Route::get('/maps/{connection}/layers/{name}/render', [MapApiController::class, 'renderLayer'])
                    ->name('mapserver.api.maps.layers.render');

                Route::get('/maps/{connection}/legend', [MapApiController::class, 'legend'])
                    ->name('mapserver.api.maps.legend');
            });
    });

    it('lists configured connections', function () {
        config(['mapserver.maps' => [
            'main' => ['mapfile' => '/path/to/main.map'],
            'cadastre' => ['mapfile' => '/path/to/cadastre.map'],
        ]]);

        $response = $this->getJson('/mapserver/api/maps');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'main')
            ->assertJsonPath('data.1.name', 'cadastre');
    });

    it('returns map info for a connection', function () {
        $response = $this->getJson('/mapserver/api/maps/main');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['name', 'width', 'height', 'extent', 'units', 'imageType', 'layerCount']]);
    })->skip(
        fn () => ! extension_loaded('mapscript'),
        'MapScript extension not loaded'
    );

    it('returns map metadata for a connection', function () {
        $response = $this->getJson('/mapserver/api/maps/main/metadata');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    })->skip(
        fn () => ! extension_loaded('mapscript'),
        'MapScript extension not loaded'
    );

    it('lists layers for a connection', function () {
        $response = $this->getJson('/mapserver/api/maps/main/layers');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    })->skip(
        fn () => ! extension_loaded('mapscript'),
        'MapScript extension not loaded'
    );

    it('returns 422 for invalid status on layer update', function () {
        $response = $this->patchJson('/mapserver/api/maps/main/layers/test', [
            'status' => 'invalid',
        ]);

        $response->assertStatus(422);
    });
});
