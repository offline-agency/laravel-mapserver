# Laravel MapServer

[![CI](https://github.com/offline-agency/laravel-mapserver/actions/workflows/ci.yml/badge.svg)](https://github.com/offline-agency/laravel-mapserver/actions)
[![codecov](https://codecov.io/gh/offline-agency/laravel-mapserver/branch/main/graph/badge.svg)](https://codecov.io/gh/offline-agency/laravel-mapserver)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/offline-agency/laravel-mapserver.svg)](https://packagist.org/packages/offline-agency/laravel-mapserver)
[![PHP Version](https://img.shields.io/packagist/php-v/offline-agency/laravel-mapserver.svg)](https://packagist.org/packages/offline-agency/laravel-mapserver)
[![License](https://img.shields.io/packagist/l/offline-agency/laravel-mapserver.svg)](https://packagist.org/packages/offline-agency/laravel-mapserver)

Modern Laravel integration for the MapServer SWIG MapScript PHP API. Wraps the raw `php_mapscript.so` extension with an idiomatic service layer, DTOs, and OGC endpoint support.

## Requirements

- PHP ^8.5
- Laravel ^12.0 | ^13.0
- MapServer 8.4+ with SWIG MapScript PHP extension (`php_mapscript.so`)

## Installation

```bash
composer require offline-agency/laravel-mapserver
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag=mapserver-config
```

## Configuration

The configuration file (`config/mapserver.php`) uses a multi-map connections pattern similar to Laravel's database configuration:

```php
return [
    'default' => env('MAPSERVER_CONNECTION', 'main'),

    'maps' => [
        'main' => [
            'mapfile' => env('MAPSERVER_MAPFILE', ''),
            'cache' => false,
            'cache_ttl' => 3600,
        ],
        'cadastre' => [
            'mapfile' => env('MAPSERVER_CADASTRE_MAPFILE', ''),
        ],
    ],

    'ogc' => [
        'enabled' => env('MAPSERVER_OGC_ENABLED', false),
        'prefix' => 'mapserver',
        'middleware' => ['web'],
    ],
];
```

## Quick Start

### Render a Map

```php
use OfflineAgency\LaravelMapserver\Facades\MapServer;

// Render the default map
$image = MapServer::renderer()->render();
return $image->toResponse();

// Render with custom extent and size
$image = MapServer::renderer()
    ->setSize(1024, 768)
    ->setExtent(new BoundingBox(11.0, 45.0, 12.0, 46.0))
    ->render();
```

### Work with Layers

```php
use OfflineAgency\LaravelMapserver\Facades\MapServer;

// List all layers
$layers = MapServer::layers()->all();

// Find a specific layer
$layer = MapServer::layers()->findOrFail('roads');

// Enable/disable layers
MapServer::layers()
    ->enable('roads', 'buildings')
    ->disable('boundaries');

// Set a filter
MapServer::layers()->setFilter('parcels', "([area] > 1000)");
```

### Render a Single Layer

```php
$image = MapServer::renderer()->renderLayer('roads');
return $image->toResponse();
```

### Multi-Map Connections

```php
// Use a named connection
$image = MapServer::connection('cadastre')->renderer()->render();

// Get layers from a specific connection
$layers = MapServer::connection('cadastre')->layers()->all();
```

### Dependency Injection

```php
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;

class MapController extends Controller
{
    public function show(MapRendererInterface $renderer): Response
    {
        return $renderer->render()->toResponse();
    }

    public function layers(LayerManagerInterface $layers): JsonResponse
    {
        return response()->json($layers->all());
    }
}
```

### Helper Function

```php
// Default connection
$image = mapserver()->renderer()->render();

// Named connection
$image = mapserver('cadastre')->renderer()->render();
```

## OGC Endpoints

Enable OGC WMS/WFS endpoints by setting `MAPSERVER_OGC_ENABLED=true` in your `.env` file.

Available routes (with default `mapserver` prefix):

| Method     | URI                | Description        |
|------------|--------------------|--------------------|
| GET/POST   | `/mapserver/wms`   | WMS endpoint       |
| GET/POST   | `/mapserver/wfs`   | WFS endpoint       |
| GET        | `/mapserver/map`   | Direct map render  |
| GET        | `/mapserver/legend` | Legend image       |

Example WMS GetCapabilities request:

```
GET /mapserver/wms?SERVICE=WMS&REQUEST=GetCapabilities
```

## Data Transfer Objects

All data returned from the package uses immutable readonly DTOs:

- **BoundingBox** - Geographic extent with `minX`, `minY`, `maxX`, `maxY`
- **MapImage** - Rendered image with `bytes`, `format`, `width`, `height`, `mimeType`
- **LayerInfo** - Layer metadata snapshot
- **Projection** - Coordinate reference system definition
- **OutputFormat** - Output format configuration

## Thread Safety

The MapServer `msIO_*` buffer functions used for OGC dispatch are global state and **NOT thread-safe**. Do not use OGC endpoints with Swoole, Octane, or FrankenPHP. Use php-fpm for production MapServer workloads.

## MapServer Installation

The `php_mapscriptng.so` extension must be installed separately. The recommended approach is Docker, but native installation is also supported.

**[Full installation guide](docs/mapscript-setup.md)** — covers Docker, Ubuntu/Debian, macOS, manual compilation, verification, and troubleshooting.

Quick start with Docker (no native installation needed):

```bash
docker build -t laravel-mapserver .
docker compose run --rm shell
# Now inside the container with MapScript loaded
```

Quick start on Ubuntu/Debian:

```bash
sudo apt-get install php-mapscript   # if available for your PHP version
# Or compile from source — see docs/mapscript-setup.md
```

## Docker

Two Docker images are provided:

| Image | Base | Purpose | Size |
|-------|------|---------|------|
| `Dockerfile` | php:8.5-cli | Development and testing | ~2 GB |
| `docker/Dockerfile` | php:8.5-fpm | Production (multi-stage) | ~400 MB |

### Development / Testing

```bash
# Run the full test suite with MapScript loaded
docker compose run --rm test

# Interactive shell for debugging
docker compose run --rm shell
```

### Production

Build the multi-stage FPM image for your Laravel application:

```bash
docker build -f docker/Dockerfile -t myapp-mapserver .
```

See `docker-compose.yml` for a commented production example pairing PHP-FPM with nginx.

## Testing

```bash
composer test          # Run tests (MapScript tests skipped without extension)
composer test-coverage # Run tests with coverage
composer analyse       # Run PHPStan (level 9)
composer format        # Run Laravel Pint
composer ci            # Run all checks
```

Tests requiring `php_mapscript` are automatically skipped when the extension is not loaded. Use Docker for the complete suite.

## Documentation

Full documentation, including the OGC and REST API references, lives at
[offline-agency.github.io/laravel-mapserver](https://offline-agency.github.io/laravel-mapserver).

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Sponsors

Building open-source GIS tooling for Laravel takes time. If this package
helps your project, please consider sponsoring development:

- [GitHub Sponsors](https://github.com/sponsors/offline-agency)
- [offlineagency.it](https://offlineagency.it)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
