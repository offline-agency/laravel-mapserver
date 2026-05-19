# Configuration

The package config lives at `config/mapserver.php` after running
`php artisan vendor:publish --tag=mapserver-config`.

## Map connections

Multiple maps are supported, just like Laravel database connections:

```php
'default' => env('MAPSERVER_DEFAULT', 'main'),

'maps' => [
    'main' => [
        'mapfile' => storage_path('mapserver/default.map'),
        'cache' => true,
        'cache_ttl' => 3600,
    ],
    'cadastre' => [
        'mapfile' => storage_path('mapserver/cadastre.map'),
    ],
],
```

Select a non-default connection at runtime via
`MapServer::connection('cadastre')`.

## OGC routing

```php
'ogc' => [
    'enabled'    => env('MAPSERVER_OGC_ENABLED', false),
    'prefix'     => env('MAPSERVER_OGC_PREFIX', 'mapserver'),
    'middleware' => [],
],
```

When enabled, `GET|POST /{prefix}/wms` and `GET|POST /{prefix}/wfs` route
to MapServer's `OWSDispatch`.

## REST API

```php
'api' => [
    'enabled'    => env('MAPSERVER_API_ENABLED', false),
    'prefix'     => env('MAPSERVER_API_PREFIX', 'mapserver/api'),
    'middleware' => ['api'],
],
```

## Paths

```php
'paths' => [
    'fonts'       => env('MAPSERVER_FONTS_PATH'),
    'symbols'     => env('MAPSERVER_SYMBOLS_PATH'),
    'projections' => env('MAPSERVER_PROJ_PATH', '/usr/share/proj'),
    'temp'        => storage_path('mapserver/tmp'),
],
```

## Environment variables

| Variable                  | Default                           | Purpose                                    |
|---------------------------|-----------------------------------|--------------------------------------------|
| `MAPSERVER_DEFAULT`       | `main`                            | Default connection name                    |
| `MAPSERVER_MAPFILE`       | —                                 | Path to default `.map` file                |
| `MAPSERVER_OGC_ENABLED`   | `false`                           | Toggle OGC routes                          |
| `MAPSERVER_OGC_PREFIX`    | `mapserver`                       | OGC route prefix                           |
| `MAPSERVER_API_ENABLED`   | `false`                           | Toggle REST API routes                     |
| `MAPSERVER_API_PREFIX`    | `mapserver/api`                   | REST API route prefix                      |
| `MAPSERVER_FONTS_PATH`    | —                                 | Font set path                              |
| `MAPSERVER_PROJ_PATH`     | `/usr/share/proj`                 | PROJ data directory                        |
| `MAPSERVER_DEBUG`         | `false`                           | Enable MapServer verbose error logging     |
