<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Symfony\Component\Yaml\Yaml;

final class OpenApiController extends Controller
{
    public function spec(Request $request): JsonResponse
    {
        $path = __DIR__.'/../../../docs/openapi.yaml';

        /** @var array<string, mixed> $spec */
        $spec = Yaml::parseFile($path);

        $prefix = is_string(config('mapserver.ogc.prefix')) ? config('mapserver.ogc.prefix') : 'mapserver';

        if (isset($spec['servers']) && is_array($spec['servers'])) {
            /** @var array<int, array<string, mixed>> $servers */
            $servers = $spec['servers'];

            if (isset($servers[0]) && is_array($servers[0])) {
                /** @var array<string, mixed> $firstServer */
                $firstServer = $servers[0];

                if (isset($firstServer['variables']) && is_array($firstServer['variables']) && isset($firstServer['variables']['prefix']) && is_array($firstServer['variables']['prefix'])) {
                    $firstServer['variables']['prefix']['default'] = $prefix;
                    $servers[0] = $firstServer;
                    $spec['servers'] = $servers;
                }
            }
        }

        return new JsonResponse($spec, 200, [
            'Content-Type' => 'application/json',
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    public function ui(): Response
    {
        $specUrl = route('mapserver.openapi.spec');

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Laravel MapServer — API Documentation</title>
            <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
        </head>
        <body>
            <div id="swagger-ui"></div>
            <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
            <script>
                SwaggerUIBundle({
                    url: "{$specUrl}",
                    dom_id: '#swagger-ui',
                    presets: [
                        SwaggerUIBundle.presets.apis,
                        SwaggerUIBundle.SwaggerUIStandalonePreset,
                    ],
                    layout: 'BaseLayout',
                });
            </script>
        </body>
        </html>
        HTML;

        return new Response($html, 200, [
            'Content-Type' => 'text/html',
        ]);
    }
}
