# API reference

Curated reference. For full inline documentation, browse the
[`src/`](https://github.com/offline-agency/laravel-mapserver/tree/main/src)
directory.

## Manager and facade

- `OfflineAgency\LaravelMapserver\MapServerManager`
  Multi-connection entrypoint. `connection($name)`, `renderer()`,
  `layers()`, `loader()`, `introspector()`, `wms()`, `wfs()`.
- `OfflineAgency\LaravelMapserver\Facades\MapServer`
  Static facade over the manager.

## Services

| Class | Contract |
|-------|----------|
| `Services\MapFileLoader` | `Contracts\MapFileLoaderInterface` |
| `Services\MapRenderer` | `Contracts\MapRendererInterface` |
| `Services\LayerManager` | `Contracts\LayerManagerInterface` |
| `Services\WmsHandler` | `Contracts\OgcHandlerInterface` |
| `Services\WfsHandler` | `Contracts\OgcHandlerInterface` |
| `Services\MapIntrospector` | `Contracts\MapIntrospectorInterface` |

## Data objects

- `BoundingBox` (`minX`, `minY`, `maxX`, `maxY`, `width()`, `height()`,
  `contains()`, `intersects()`, `toArray()`, `applyTo(rectObj)`)
- `MapImage` (`bytes`, `format`, `width`, `height`, `mimeType`,
  `toResponse()`, `toBase64()`, `toDataUri()`)
- `MapInfo`, `LayerInfo`, `ClassInfo`, `Projection`, `OutputFormat`
- `OgcCapabilities` (`service`, `version`, `xml`, `toResponse()`)
- `FeatureCollection` (`features`, `extent`, `projection`, `totalCount`,
  `toGeoJson()`, `toResponse()`)

## Enums

`LayerType`, `Status`, `ConnectionType`, `ImageMode`, `MapUnit`,
`OutputFormatType`, `OgcService`, `WmsVersion`, `WmsImageFormat`.

## Exceptions

All extend `MapServerException`:

`ExtensionNotLoadedException`, `MapFileNotFoundException`,
`MapFileInvalidException`, `LayerNotFoundException`, `RenderException`,
`InvalidProjectionException`, `IntrospectionException`,
`OgcRequestException`.

## Events

- `MapFileLoaded(string $path)`
- `MapRendered(int $width, int $height, ?BoundingBox $extent, ?OutputFormatType $format, float $durationMs)`
- `LayerToggled(string $connection, string $layerName, bool $enabled)`
- `OgcRequestHandled(OgcService $service, string $request, float $durationMs)`
