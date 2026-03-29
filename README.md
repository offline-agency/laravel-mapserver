# Laravel MapServer

[![CI](https://github.com/offline-agency/laravel-mapserver/actions/workflows/ci.yml/badge.svg)](https://github.com/offline-agency/laravel-mapserver/actions)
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

The `php_mapscript.so` extension must be installed separately. On Ubuntu/Debian:

```bash
sudo apt-get install php-mapscript
```

On macOS with Homebrew, you may need to compile MapServer from source with SWIG PHP bindings enabled.

## Testing

```bash
composer test          # Run tests (MapScript tests skipped without extension)
composer test-coverage # Run tests with coverage
composer analyse       # Run PHPStan (level 9)
composer format        # Run Laravel Pint
composer ci            # Run all checks
```

Tests that require the `php_mapscript` extension are automatically skipped when the extension is not loaded.

### Full Integration Tests with Docker

To run the complete test suite including MapScript integration tests:

```bash
# Build the Docker image (PHP 8.5 + MapServer 8.4 SWIG)
docker build -t laravel-mapserver .

# Run all tests (0 skipped)
docker compose run --rm test

# Open a shell for debugging
docker compose run --rm shell
```

The Docker image compiles MapServer from source with SWIG PHP bindings, so all tests run including rendering, layer management, and OGC dispatch.

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
