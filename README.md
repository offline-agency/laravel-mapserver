# Laravel MapServer

[![CI](https://github.com/offline-agency/laravel-mapserver/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/offline-agency/laravel-mapserver/actions/workflows/ci.yml?query=branch%3Amain)
[![PHP 8.5 | 8.6](https://img.shields.io/badge/PHP-8.5%20%7C%208.6-777bb4?logo=php&logoColor=white)](#supported-versions)
[![Laravel 12 | 13](https://img.shields.io/badge/Laravel-12%20%7C%2013-ff2d20?logo=laravel&logoColor=white)](#supported-versions)
[![MapServer 8.4](https://img.shields.io/badge/MapServer-8.4%20(SWIG%20MapScript)-2c7fb8)](docs/mapscript-setup.md)
[![Line coverage 100%](https://img.shields.io/badge/line%20coverage-100%25%20(enforced%20in%20CI)-brightgreen)](docs/testing.md#coverage)
[![Larastan level 10](https://img.shields.io/badge/Larastan-level%2010-2a5ea7)](phpstan.neon)
[![Code style: Pint](https://img.shields.io/badge/code%20style-Pint-orange)](https://laravel.com/docs/pint)
[![Pest 5](https://img.shields.io/badge/tested%20with-Pest%205-f472b6)](https://pestphp.com)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue)](LICENSE.md)

Modern Laravel integration for the MapServer SWIG MapScript PHP API. Wraps the raw `php_mapscriptng.so` extension with an idiomatic service layer, DTOs, and OGC endpoint support.

The static badges state what the CI workflow on `main` enforces; the CI badge shows whether it currently passes.

## Requirements

- PHP ^8.5 (NTS builds; PHP 8.6 needs the SWIG note below)
- Laravel ^12.0 | ^13.0
- MapServer 8.4 with the SWIG PHP MapScript extension (`php_mapscriptng.so`), built against the same PHP you run

### Supported versions

Every CI run builds MapServer 8.4.0 and its PHP binding from source for each PHP version (no cache), checks that the extension loads into that PHP, and runs a consumer smoke test (package discovery, boot, native rendering, WMS) from a separate Composer project.

| PHP | Laravel | What CI proves |
|-----|---------|----------------|
| 8.6 | 13 | Full suite on Pest 5 in parallel, 100% line coverage with real MapScript |
| 8.5 | 13 | Full suite on Pest 5 in parallel, 100% line coverage with real MapScript |
| 8.5 | 12 | Full suite on Pest 4 (Pest 5 needs `symfony/process` 8, Laravel 12 pins 7) |
| 8.6 | 12 | Runtime only: native build and consumer smoke test. No Pest release installs on PHP 8.6 with Laravel 12 |

**PHP 8.6 and SWIG:** no released SWIG (up to 4.5.1) generates PHP 8.6 compatible code yet. Build the binding with SWIG from `swig/swig` master (CI pins commit `788dabc1561374369585b93362bcf8a8f774b97d`); see [docs/mapscript-setup.md](docs/mapscript-setup.md#php-86).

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
| `Dockerfile` | php:8.5-cli (default) or php:8.6-nts | Development and testing, built in CI | ~2 GB |
| `docker/Dockerfile` | php:8.5-fpm | Production example (multi-stage), not built in CI | ~400 MB |

### Development / Testing

```bash
# Run the full test suite with MapScript loaded (PHP 8.5)
docker compose run --rm test

# Same on PHP 8.6 (NTS image, SWIG from master)
PHP_VERSION=8.6 PHP_VARIANT=nts SWIG_REF=788dabc1561374369585b93362bcf8a8f774b97d \
  docker compose run --rm --build test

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
composer analyse       # Run Larastan (level 10)
composer format        # Run Laravel Pint
composer ci            # Run all checks
```

Tests requiring `php_mapscriptng.so` are skipped when the extension is not loaded, so the 100% coverage gate only means something with the extension: use Docker (or a native build) for the complete suite. See [docs/testing.md](docs/testing.md).

## Documentation

The full documentation lives in [`docs/`](docs/index.md):

- Getting started: [Installation](docs/installation.md), [MapScript setup](docs/mapscript-setup.md), [Configuration](docs/configuration.md), [Quick start](docs/quick-start.md)
- Features: [Map rendering](docs/map-rendering.md), [Layer management](docs/layer-management.md), [OGC services](docs/ogc-services.md), [REST API](docs/rest-api.md) ([OpenAPI spec](docs/openapi.yaml))
- Integrations: [Filament plugin](docs/filament-plugin.md), [Docker](docs/docker.md)
- Reference: [Testing](docs/testing.md), [API reference](docs/api-reference.md), [Upgrade guide](docs/upgrade-guide.md)

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Sponsors

Building open-source GIS tooling for Laravel takes time. If this package
helps your project, please consider sponsoring development:

- [GitHub Sponsors](https://github.com/sponsors/offline-agency)
- [offlineagency.it](https://offlineagency.it)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
