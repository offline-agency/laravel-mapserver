<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapApiController;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;

beforeEach(function () {
    config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../Fixtures/render.map')]);

    Route::prefix('mapserver/api')->group(function () {
        Route::get('/maps/{connection}/layers/{name}', [MapApiController::class, 'layer']);
        Route::patch('/maps/{connection}/layers/{name}', [MapApiController::class, 'updateLayer']);
        Route::get('/maps/{connection}/render', [MapApiController::class, 'render']);
        Route::get('/maps/{connection}/layers/{name}/render', [MapApiController::class, 'renderLayer']);
    });
});

it('returns a layer with its classes', function () {
    $this->getJson('/mapserver/api/maps/main/layers/left_half')
        ->assertOk()
        ->assertJsonPath('data.name', 'left_half')
        ->assertJsonPath('data.status', 'on')
        ->assertJsonPath('data.classes.0.name', 'red')
        ->assertJsonPath('data.classes.0.index', 0);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('returns 404 for an unknown layer', function (string $method, string $uri) {
    $this->json($method, $uri, $method === 'PATCH' ? ['status' => 'on'] : [])
        ->assertNotFound()
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'missing'));
})->with([
    'show' => ['GET', '/mapserver/api/maps/main/layers/missing'],
    'update' => ['PATCH', '/mapserver/api/maps/main/layers/missing'],
    'render' => ['GET', '/mapserver/api/maps/main/layers/missing/render'],
])->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('switches a layer off and on through the API', function () {
    $this->patchJson('/mapserver/api/maps/main/layers/left_half', ['status' => 'off'])
        ->assertOk()
        ->assertJsonPath('data.status', 'off');

    $this->patchJson('/mapserver/api/maps/main/layers/left_half', ['status' => 'on'])
        ->assertOk()
        ->assertJsonPath('data.status', 'on');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('sets the filter and the data of a layer through the API', function () {
    $this->patchJson('/mapserver/api/maps/main/layers/left_half', ['filter' => '([id] = 1)', 'data' => 'roads.shp'])
        ->assertOk()
        ->assertJsonPath('data.data', 'roads.shp');

    $layer = mapserver()->loader('main')->getMapObj()->getLayerByName('left_half');

    expect($layer?->getFilterString())->toBe('([id] = 1)')
        ->and($layer?->data)->toBe('roads.shp');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('renders the map with the requested layers and size', function () {
    mapserver()->layers('main')->disable('left_half');

    $response = $this->get('/mapserver/api/maps/main/render?layers=left_half&width=32&height=24')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $png = Png::decode((string) $response->getContent());

    expect([$png->width, $png->height])->toBe([32, 24])
        ->and($png->rgb(4, 12))->toBe([255, 0, 0])
        ->and($png->rgb(28, 12))->toBe([255, 255, 255]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('renders the map at its configured size when no size is requested', function () {
    $response = $this->get('/mapserver/api/maps/main/render')->assertOk();

    $png = Png::decode((string) $response->getContent());

    expect([$png->width, $png->height])->toBe([64, 48]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
