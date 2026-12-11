# Upgrading

Version-by-version breaking change log.

## Next release (after v0.0.7)

Behaviour changes found by running the package against the real MapServer
8.4 binding. Values only change where v0.0.7 reported something wrong.

### `ConnectionType` follows `MS_CONNECTION_TYPE`

`toMapScript()` / `fromMapScript()` now use MapServer's own numbering. Before,
only `PostGIS` (6) was right; the others matched no MapServer version.

| Case | v0.0.7 | Now (`MS_*`) |
|------|--------|--------------|
| `Local` | 0 | 1 (`MS_SHAPEFILE`) |
| `SDE` | 1 | 3 (`MS_UNUSED_2`) |
| `OGR` | 2 | 4 |
| `WMS` | 3 | 7 |
| `OracleSpatial` | 4 | 8 |
| `WFS` | 5 | 9 |
| `PostGIS` | 6 | 6 (unchanged) |
| `Plugin` | 7 | 13 |
| `Union` | 8 | 14 |
| `Contour` | 9 | 16 |
| `KernelDensity` | 10 | 17 |
| `FlatGeobuf` | 11 | 19 |

So v0.0.7 read a shapefile layer (1) as `SDE` and a WMS layer (7) as
`Plugin`. `fromMapScript()` now reads 0, 1 and 2 (`MS_INLINE`,
`MS_SHAPEFILE`, `MS_TILED_SHAPEFILE`) as `Local`.

`fromMapScript()` throws `ValueError` for connection types the enum has no
case for (graticule, raster, ...). If you stored the integers, map them with
the table above. Values stored from `ConnectionType::PostGIS` need no change.

### `MapUnit`

7 is `MS_PERCENTAGES` (new case `MapUnit::Percentages`); `NauticalMiles` is 8.

### Layer opacity

MapServer 8 moved layer opacity into `COMPOSITE` blocks, so v0.0.7 reported
`LayerInfo::$opacity` as 0 for every layer. It now reports
`layerObj::getOpacity()`: 100 for a layer without a `COMPOSITE OPACITY`.
`LAYER ... OPACITY n` is a parse error in MapServer 8 mapfiles; use
`COMPOSITE OPACITY n END`.

### `LayerInfo::$extent`

It is the layer's declared `EXTENT`, or `null` when the mapfile declares
none (MapServer leaves it at -1,-1,-1,-1); it is not computed from features.

### `WmtsUrlBuilder::getTileTemplate()`

- The KVP template (`restful: false`) keeps `{z}`, `{x}`, `{y}` literal
  (v0.0.7: `%7Bz%7D`...), so tile clients substitute them. Code that
  decoded them itself can drop that step; decoding twice is harmless.
- Trailing slashes are trimmed from the path only, so a token ending in `/`
  is kept.
- A base URL with a query string (e.g. `?_t=token`) now gives a valid URL:
  KVP parameters follow with `&`; the RESTful path goes before the query.

### Legacy WMS version and format IDs

`WmsUrlBuilder::versionFromLegacyId()` / `WmsVersion::fromLegacyId()` and
`formatFromLegacyId()` / `WmsImageFormat::fromLegacyId()` now follow the
GisClient/Author lookup tables (`e_wmsversion`, `e_outputformat`):

| ID | Version v0.0.7 | Now | | ID | Format v0.0.7 | Now |
|----|----------------|-----|-|----|---------------|-----|
| 1 (1.0.0) | 1.1.1 | 1.1.1 | | 4 ("PNG 8 bit") | `image/gif` | `image/png8` |
| 2 (1.1.0) | 1.3.0 | 1.1.1 | | | | |
| 3 (1.1.1) | 1.3.0 | 1.1.1 | | | | |
| 4 (1.3.0) | 1.3.0 | 1.3.0 | | | | |

So a layer stored with version 3 now gets `VERSION=1.1.1&SRS=…` instead of
`VERSION=1.3.0&CRS=…` (1.3.0 also swaps the axis order of geographic CRSs),
and format 4 no longer requests GIF, which MapServer 8 cannot produce.
Unknown IDs still fall back to 1.3.0 and PNG.

### `MapImage` width and height

They are the size of the image MapServer produced. For `legend()` and
`scalebar()` v0.0.7 reported the map's size instead.

### Constructors

`WmsHandler` and `WfsHandler` take an optional last argument `string
$mapfileRoot` (default `/mapfiles`; the service provider passes
`mapserver.paths.mapfile_root`), and `MapFileLoader` an optional
`?MapScriptExtension`. Code resolving them from the container is unaffected.

## 0.x → 1.0 (unreleased)

### Exception rename

`MapFileParseException` is now `MapFileInvalidException`. The factory
also changed name and signature:

```diff
- throw MapFileParseException::forFile($path, $error);
+ throw MapFileInvalidException::forPath($path, $reason);
```

Update any catch clauses accordingly. The exception still extends
`MapServerException`.

### `OgcRequestHandled` now carries a `successful` flag

The event has a new `bool $successful` field (defaults to `true`). It is
set to `false` when the WMS/WFS handler raises before producing a
response. Listeners that aggregate request metrics should branch on it
to avoid conflating failures with successes.

### OGC handlers implement a shared contract

`WmsHandler` and `WfsHandler` now implement `OgcHandlerInterface`. They
expose `service(): OgcService` in addition to `handleRequest()`. Custom
handlers should follow suit.

### OGC middleware accepts only `OgcService` values

`ValidateOgcRequest` now validates the `SERVICE` query parameter against
the `OgcService` backed enum (`WMS`, `WFS`). Any other value returns a
`<ServiceExceptionReport>` with HTTP 400.

### REST API resources

`GET /maps/{connection}` and `GET /maps/{connection}/layers` now produce
their JSON via `MapResource` and `LayerResource`. The wire shape is
unchanged (`{ "data": ... }`); only the implementation moved.

### Render endpoint validation

`GET /maps/{connection}/render` is now validated by `RenderMapRequest`.
Requests with malformed `bbox`, oversized `width`/`height`, unknown
`format`, or unsupported `srs` will return HTTP 422.

### Termwind output

`mapserver:layers` and `mapserver:validate` now render via Termwind. The
new `--json` flag on `mapserver:layers` provides machine-readable output
for scripts that previously parsed the text table.

### Filament 5 plugin

Filament integration is now opt-in via
`OfflineAgency\LaravelMapserver\Filament\MapServerPlugin::make()` inside
a `PanelProvider`. No-op when the plugin is not registered.

### New `mapserver:install` command

```bash
php artisan mapserver:install
```

Publishes the config, ensures the temp directory exists, and reports the
`php_mapscript` extension status.
