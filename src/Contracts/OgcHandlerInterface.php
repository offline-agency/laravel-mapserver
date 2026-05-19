<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Contracts;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Enums\OgcService;

interface OgcHandlerInterface
{
    public function service(): OgcService;

    public function handleRequest(Request $request): Response;
}
