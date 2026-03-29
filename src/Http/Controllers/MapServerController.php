<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

final class MapServerController extends Controller
{
    public function wms(Request $request, WmsHandler $handler): Response
    {
        return $handler->handleRequest($request);
    }

    public function wfs(Request $request, WfsHandler $handler): Response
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
