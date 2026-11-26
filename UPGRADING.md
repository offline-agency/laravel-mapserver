# Upgrading

Version-by-version breaking change log.

## 0.0.7 → 0.0.8 (unreleased)

No breaking API change. What to do:

- **Upgrade if you serve WFS.** v0.0.7 cannot load `WfsHandler` (duplicate `resolveLoader()`); every WFS request fails
  with a PHP fatal. Moving to this release restores it.
- **Flush the WMS GetMap tile cache once** (`php artisan cache:clear`, or delete the keys with the prefix
  `mapserver:wms-tile:`). The cache key gained a `RESOLUTION:` part, so old entries are simply never read again; they
  are not wrong, only wasted until their TTL expires, so this is optional.
- **`MAP_RESOLUTION` now works on WMS GetMap.** A client that already sends it (for example a print at 200 DPI) will
  see labels and symbols drawn larger than before: MapServer scales them by `RESOLUTION / DEFRESOLUTION` of the
  mapfile. Check that the mapfile's `DEFRESOLUTION` equals its `RESOLUTION` (72 in Author's generated mapfiles) so
  that a screen request (no parameter) is unchanged. Values outside 36 to 1200 are ignored.
- Redeploy the MapServer service that runs this package after bumping it; the Composer pin alone does not change a
  running service.
- Included from `main` after v0.0.7: legacy output-format ids 7 and 9 now map to PNG8, and `WmsUrlBuilder` accepts a
  base URL that already has a query string.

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
