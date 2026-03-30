<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\OpenApiController;

$prefix = config('mapserver.ogc.prefix', 'mapserver');
$path = config('mapserver.openapi.path', 'api-docs');
$middleware = config('mapserver.openapi.middleware', []);

Route::prefix($prefix)
    ->middleware($middleware)
    ->group(function () use ($path) {
        Route::get("/{$path}", [OpenApiController::class, 'spec'])
            ->name('mapserver.openapi.spec');

        Route::get("/{$path}/ui", [OpenApiController::class, 'ui'])
            ->name('mapserver.openapi.ui');
    });
