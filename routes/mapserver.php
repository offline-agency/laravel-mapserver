<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapServerController;
use OfflineAgency\LaravelMapserver\Http\Middleware\ValidateOgcRequest;

$prefix = config('mapserver.ogc.prefix', 'mapserver');
$middleware = config('mapserver.ogc.middleware', []);

Route::prefix($prefix)
    ->middleware($middleware)
    ->group(function () {
        Route::get('/', [MapServerController::class, 'welcome'])
            ->name('mapserver.welcome');

        Route::match(['GET', 'POST'], '/wms', [MapServerController::class, 'wms'])
            ->middleware(ValidateOgcRequest::class)
            ->name('mapserver.wms');

        Route::match(['GET', 'POST'], '/wfs', [MapServerController::class, 'wfs'])
            ->middleware(ValidateOgcRequest::class)
            ->name('mapserver.wfs');

        Route::get('/map', [MapServerController::class, 'map'])
            ->name('mapserver.map');

        Route::get('/legend', [MapServerController::class, 'legend'])
            ->name('mapserver.legend');
    });
