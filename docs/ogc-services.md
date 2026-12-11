# OGC services

When `mapserver.ogc.enabled` is `true`, the package mounts two routes:

| Path                    | Methods    | Backed by                |
|-------------------------|------------|--------------------------|
| `/{prefix}/wms`         | GET, POST  | `WmsHandler`             |
| `/{prefix}/wfs`         | GET, POST  | `WfsHandler`             |

Both handlers go through MapServer's `OWSDispatch` via the
`OgcRequestFactory` adapter, which translates the incoming
`Illuminate\Http\Request` to an `OWSRequest` object.

## Request validation

`ValidateOgcRequest` middleware enforces the `SERVICE` parameter using the
[`OgcService`](https://github.com/offline-agency/laravel-mapserver/blob/main/src/Enums/OgcService.php)
enum — only `WMS` and `WFS` are accepted. A malformed request returns a
standard `<ServiceExceptionReport>` XML body with status 400.

## Examples

```bash
# GetCapabilities (WMS)
curl 'http://localhost/mapserver/wms?SERVICE=WMS&REQUEST=GetCapabilities'

# GetMap (WMS)
curl -o map.png 'http://localhost/mapserver/wms?\
SERVICE=WMS&VERSION=1.3.0&REQUEST=GetMap&LAYERS=roads&\
BBOX=-180,-90,180,90&WIDTH=800&HEIGHT=600&CRS=EPSG:4326&FORMAT=image/png'

# GetCapabilities (WFS)
curl 'http://localhost/mapserver/wfs?SERVICE=WFS&REQUEST=GetCapabilities'
```

## QGIS / GIS clients

Point the client at `http://your-host/mapserver/wms` or `/wfs` and add a
new WMS/WFS connection. No credentials are required unless you wrap the
routes in your own auth middleware via `mapserver.ogc.middleware`.

## Events

Each handled request dispatches `OgcRequestHandled` with the service,
request type (e.g. `GETCAPABILITIES`) and duration in milliseconds.

## Threading caveat

The MapServer `msIO_*` buffer functions use **global state** and are not
thread-safe. Do not run the OGC handlers under Swoole/Octane/FrankenPHP
in multi-worker mode.

## URL builders

`WmsUrlBuilder` and `WmtsUrlBuilder` build client-side URLs for a WMS/WMTS
endpoint (this package's or an external one). A base URL may already carry a
query string, e.g. an access token: parameters are appended with `&`.

```php
use OfflineAgency\LaravelMapserver\WmsUrlBuilder;
use OfflineAgency\LaravelMapserver\WmtsUrlBuilder;

$tile = WmsUrlBuilder::make('https://maps.example.com/wms?_t=token')
    ->layers(['roads'])
    ->srid(3857)
    ->versionFromLegacyId(3)   // GisClient e_wmsversion: 1-3 -> 1.1.1, 4 -> 1.3.0
    ->formatFromLegacyId(4)    // GisClient e_outputformat: 4 "PNG 8 bit" -> image/png8
    ->getMap();                // BBOX={bbox-epsg-3857}, URL-encoded

$wmts = WmtsUrlBuilder::make('https://tiles.example.com/wmts')
    ->layer('ortho')
    ->getTileTemplate(restful: false); // literal {z}/{x}/{y}
```

Things the server side must provide:

- `image/png8` (legacy format IDs 2, 4, 7, 9) is not a MapServer built-in
  MIME type. The mapfile needs an output format with that MIME type, e.g.
  `OUTPUTFORMAT NAME "png8" DRIVER "AGG/PNG8" MIMETYPE "image/png8" IMAGEMODE PC256 END`;
  otherwise MapServer answers `Unsupported output format (image/png8)`.
- `getMap()` sends `STYLES` only when `styles()` was called, and
  `getLegendGraphic()` does not send `SLD_VERSION`. MapServer requires
  `STYLES` on GetMap and `SLD_VERSION` on a WMS 1.3.0 GetLegendGraphic, so
  add them (`STYLES=`, `SLD_VERSION=1.1.0`) where the URL is used or proxied.
  This is the v0.0.7 behaviour, kept because existing consumers append these
  parameters themselves.

`tests/Native/WmsBuilderDispatchTest.php` sends the builder's URLs for every
legacy format and version ID to MapServer.
