<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapApiController;

$prefix = config('mapserver.api.prefix', 'mapserver/api');
$middleware = config('mapserver.api.middleware', ['api']);

Route::prefix($prefix)
    ->middleware($middleware)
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
