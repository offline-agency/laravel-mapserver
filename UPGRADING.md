# Upgrading

Version-by-version breaking change log.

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
