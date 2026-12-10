<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use OfflineAgency\LaravelMapserver\Http\Requests\WfsRequest;
use OfflineAgency\LaravelMapserver\Http\Requests\WmsRequest;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

final class MapServerController extends Controller
{
    public function welcome(MapScriptExtension $extension): View
    {
        $prefix = is_string(config('mapserver.ogc.prefix')) ? config('mapserver.ogc.prefix') : 'mapserver';

        /** @var view-string $viewName */
        $viewName = 'mapserver::welcome';

        return view($viewName, [
            'packageName' => 'offline-agency/laravel-mapserver',
            'packageDescription' => 'Modern Laravel integration for MapServer SWIG MapScript API with idiomatic service layer, DTOs, and OGC endpoint support.',
            'mapscriptLoaded' => $extension->isLoaded(),
            'phpVersion' => PHP_VERSION,
            'prefix' => $prefix,
            'defaultConnection' => is_string(config('mapserver.default')) ? config('mapserver.default') : 'main',
            'maps' => array_keys((array) config('mapserver.maps', [])),
            'debug' => (bool) config('mapserver.debug', false),
            'endpoints' => [
                [
                    'name' => 'WMS',
                    'method' => 'GET / POST',
                    'uri' => "/{$prefix}/wms",
                    'description' => 'OGC Web Map Service endpoint',
                ],
                [
                    'name' => 'WFS',
                    'method' => 'GET / POST',
                    'uri' => "/{$prefix}/wfs",
                    'description' => 'OGC Web Feature Service endpoint',
                ],
                [
                    'name' => 'Map',
                    'method' => 'GET',
                    'uri' => "/{$prefix}/map",
                    'description' => 'Direct map image render',
                ],
                [
                    'name' => 'Legend',
                    'method' => 'GET',
                    'uri' => "/{$prefix}/legend",
                    'description' => 'Map legend image',
                ],
            ],
        ]);
    }

    public function wms(WmsRequest $request, WmsHandler $handler): Response
    {
        return $handler->handleRequest($request);
    }

    public function wfs(WfsRequest $request, WfsHandler $handler): Response
    {
        return $handler->handleRequest($request);
    }

    public function map(Request $request, MapRenderer $renderer): Response
    {
        return $renderer->render()->toResponse();
    }

    public function legend(Request $request, MapRenderer $renderer): Response
    {
        return $renderer->legend()->toResponse();
    }
}
