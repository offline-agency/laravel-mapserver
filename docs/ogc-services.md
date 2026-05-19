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
