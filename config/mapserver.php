<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Map Connection
    |--------------------------------------------------------------------------
    |
    | The default map connection to use when none is specified.
    |
    */

    'default' => env('MAPSERVER_CONNECTION', 'main'),

    /*
    |--------------------------------------------------------------------------
    | Map Connections
    |--------------------------------------------------------------------------
    |
    | Each connection represents a MapServer mapfile with its configuration.
    | You may define as many connections as required.
    |
    */

    'maps' => [
        'main' => [
            'mapfile' => env('MAPSERVER_MAPFILE', ''),
            'cache' => env('MAPSERVER_CACHE', false),
            'cache_ttl' => env('MAPSERVER_CACHE_TTL', 3600),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OGC Endpoints
    |--------------------------------------------------------------------------
    |
    | Enable WMS/WFS endpoints and configure their route prefix and middleware.
    |
    */

    'ogc' => [
        'enabled' => env('MAPSERVER_OGC_ENABLED', false),
        'prefix' => env('MAPSERVER_OGC_PREFIX', 'mapserver'),
        'middleware' => ['web'],
        // null = inherit maps.{connection}.cache for WMS GetMap square tiles
        'wms_tile_cache' => env('MAPSERVER_WMS_TILE_CACHE'),
        'wms_tile_sizes' => [512],
        'wms_tile_cache_control' => env('MAPSERVER_WMS_TILE_CACHE_CONTROL', 'public'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Interactive Viewer
    |--------------------------------------------------------------------------
    |
    | An OpenLayers map page (served under the OGC prefix) that renders the
    | configured connection's layers via the WMS endpoint, with pan/zoom and
    | live layer toggling. Requires the OGC and API endpoints to be enabled.
    |
    | `projections` maps an EPSG code to its proj4 definition so the viewer can
    | display data in non-web-mercator coordinate systems.
    |
    */

    'viewer' => [
        'enabled' => env('MAPSERVER_VIEWER_ENABLED', false),
        'route' => env('MAPSERVER_VIEWER_ROUTE', 'viewer'),
        'tile_size' => (int) env('MAPSERVER_VIEWER_TILE_SIZE', 512),
        'projections' => [
            'EPSG:32632' => '+proj=utm +zone=32 +datum=WGS84 +units=m +no_defs',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAPI Documentation
    |--------------------------------------------------------------------------
    |
    | Expose the OpenAPI specification and an optional Swagger UI for the
    | endpoints registered by this package.
    |
    */

    'openapi' => [
        'enabled' => env('MAPSERVER_OPENAPI_ENABLED', false),
        'path' => env('MAPSERVER_OPENAPI_PATH', 'api-docs'),
        'middleware' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | REST API
    |--------------------------------------------------------------------------
    |
    | Enable JSON REST API endpoints for programmatic access to map
    | connections, layers, rendering and introspection.
    |
    */

    'api' => [
        'enabled' => env('MAPSERVER_API_ENABLED', false),
        'prefix' => env('MAPSERVER_API_PREFIX', 'mapserver/api'),
        'middleware' => ['api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Paths
    |--------------------------------------------------------------------------
    |
    | File system paths used by MapServer for fonts, symbols, projections,
    | and temporary file storage.
    |
    */

    'paths' => [
        'fonts' => env('MAPSERVER_FONTS_PATH', ''),
        'symbols' => env('MAPSERVER_SYMBOLS_PATH', ''),
        'projections' => env('MAPSERVER_PROJ_PATH', ''),
        'temp' => env('MAPSERVER_TEMP_PATH', storage_path('app/mapserver')),
        // Root directory from which dynamic map= paths are allowed. Any map= value
        // not starting with this prefix is rejected and falls back to MAPSERVER_MAPFILE.
        // Defaults to /mapfiles (the docker-compose.alpha volume mount).
        'mapfile_root' => env('MAPSERVER_MAPFILE_ROOT', '/mapfiles'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Debug Mode
    |--------------------------------------------------------------------------
    |
    | Enable MapServer debug output. Should only be used in development.
    |
    */

    'debug' => env('MAPSERVER_DEBUG', false),

];
