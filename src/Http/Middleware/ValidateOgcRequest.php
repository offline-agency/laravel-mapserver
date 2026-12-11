<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use Symfony\Component\HttpFoundation\Response;

final class ValidateOgcRequest
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $service = strtoupper((string) $request->query('SERVICE', ''));

        if (OgcService::tryFrom($service) === null) {
            return new \Illuminate\Http\Response(
                '<?xml version="1.0" encoding="UTF-8"?>'
                .'<ServiceExceptionReport>'
                .'<ServiceException>Missing or invalid SERVICE parameter. Must be WMS or WFS.</ServiceException>'
                .'</ServiceExceptionReport>',
                400,
                ['Content-Type' => 'application/xml'],
            );
        }

        return $next($request);
    }
}
