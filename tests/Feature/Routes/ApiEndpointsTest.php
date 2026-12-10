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
        config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../../Fixtures/test.map')]);

        $response = $this->getJson('/mapserver/api/maps/main');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['name', 'width', 'height', 'extent', 'units', 'imageType', 'layerCount']]);
    })->skip(
        fn () => ! extension_loaded('mapscript'),
        'MapScript extension not loaded'
    );

    it('returns map metadata for a connection', function () {
        config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../../Fixtures/test.map')]);

        $response = $this->getJson('/mapserver/api/maps/main/metadata');

        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    })->skip(
        fn () => ! extension_loaded('mapscript'),
        'MapScript extension not loaded'
    );

    it('lists layers for a connection', function () {
        config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../../Fixtures/test.map')]);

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

    it('returns an empty list when no connections are configured', function () {
        config(['mapserver.maps' => []]);

        $response = $this->getJson('/mapserver/api/maps');

        $response->assertStatus(200)
            ->assertExactJson(['data' => []]);
    });

    it('coerces non-array map entries into an empty mapfile', function () {
        config(['mapserver.maps' => [
            'broken' => 'not-an-array',
        ]]);

        $response = $this->getJson('/mapserver/api/maps');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.name', 'broken')
            ->assertJsonPath('data.0.mapfile', '');
    });

    it('returns 500 when introspection fails without the mapscript extension', function () {
        $response = $this->getJson('/mapserver/api/maps/main');

        $response->assertStatus(500)
            ->assertJsonStructure(['message']);
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 for metadata when the mapscript extension is unavailable', function () {
        $response = $this->getJson('/mapserver/api/maps/main/metadata');

        $response->assertStatus(500);
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 for layers when the mapscript extension is unavailable', function () {
        $response = $this->getJson('/mapserver/api/maps/main/layers');

        $response->assertStatus(500);
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 on layer lookup when the mapscript extension is unavailable', function () {
        $response = $this->getJson('/mapserver/api/maps/main/layers/roads');

        $response->assertStatus(500);
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 on render when the mapscript extension is unavailable', function () {
        $response = $this->getJson('/mapserver/api/maps/main/render');

        expect($response->getStatusCode())->toBe(500)
            ->and($response->headers->get('Content-Type'))->toBe('application/json')
            ->and($response->json('message'))->toBeString();
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 on renderLayer when the mapscript extension is unavailable', function () {
        $response = $this->getJson('/mapserver/api/maps/main/layers/roads/render');

        expect($response->getStatusCode())->toBe(500)
            ->and($response->headers->get('Content-Type'))->toBe('application/json');
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 on legend when the mapscript extension is unavailable', function () {
        $response = $this->getJson('/mapserver/api/maps/main/legend');

        expect($response->getStatusCode())->toBe(500)
            ->and($response->headers->get('Content-Type'))->toBe('application/json');
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 500 on updateLayer when the mapscript extension is unavailable', function () {
        $response = $this->patchJson('/mapserver/api/maps/main/layers/roads', [
            'status' => 'on',
        ]);

        $response->assertStatus(500)
            ->assertJsonStructure(['message']);
    })->skip(
        fn () => extension_loaded('mapscript'),
        'mapscript loaded — failure path not exercised'
    );

    it('returns 422 when status is empty on layer update', function () {
        $response = $this->patchJson('/mapserver/api/maps/main/layers/roads', [
            'status' => '',
        ]);

        $response->assertStatus(422);
    });

    it('accepts status=on without validation errors', function () {
        // We expect 500 because mapscript isn't loaded, but the request validation must pass first.
        $response = $this->patchJson('/mapserver/api/maps/main/layers/roads', [
            'status' => 'on',
        ]);

        expect($response->getStatusCode())->not->toBe(422);
    });

    it('accepts status=off without validation errors', function () {
        $response = $this->patchJson('/mapserver/api/maps/main/layers/roads', [
            'status' => 'off',
        ]);

        expect($response->getStatusCode())->not->toBe(422);
    });

    it('rejects status=true (boolean) on layer update', function () {
        $response = $this->patchJson('/mapserver/api/maps/main/layers/roads', [
            'status' => true,
        ]);

        $response->assertStatus(422);
    });

    it('the maps listing exposes a "data" array under the JSON root', function () {
        config(['mapserver.maps' => ['main' => ['mapfile' => '/a.map']]]);

        $response = $this->getJson('/mapserver/api/maps');

        $response->assertJsonStructure(['data' => [['name', 'mapfile']]]);
    });

    it('the maps listing preserves config order', function () {
        config(['mapserver.maps' => [
            'zebra' => ['mapfile' => '/z'],
            'apple' => ['mapfile' => '/a'],
            'mango' => ['mapfile' => '/m'],
        ]]);

        $names = collect($this->getJson('/mapserver/api/maps')->json('data'))
            ->pluck('name')
            ->all();

        expect($names)->toBe(['zebra', 'apple', 'mango']);
    });

    it('the maps listing returns 200 with empty data array when config is missing', function () {
        config(['mapserver.maps' => null]);

        $response = $this->getJson('/mapserver/api/maps');

        $response->assertStatus(200)->assertExactJson(['data' => []]);
    });

    it('the maps listing tolerates non-array entries gracefully', function () {
        config(['mapserver.maps' => [
            'good' => ['mapfile' => '/g.map'],
            'broken' => 42,
        ]]);

        $response = $this->getJson('/mapserver/api/maps');

        $response->assertStatus(200);
        expect($response->json('data'))->toHaveCount(2);
    });

    it('returns 500 with a JSON message field on legend failure', function () {
        $response = $this->getJson('/mapserver/api/maps/main/legend');

        expect($response->getStatusCode())->toBe(500)
            ->and($response->json('message'))->toBeString();
    })->skip(fn () => extension_loaded('mapscript'), 'mapscript loaded — failure path not exercised');
});
