# Upgrade guide

See [`UPGRADING.md`](https://github.com/offline-agency/laravel-mapserver/blob/main/UPGRADING.md)
for the version-by-version breaking-change log. Highlights:

## 0.x → 1.0

- **Exception rename**: `MapFileParseException::forFile($path, $error)` is
  now `MapFileInvalidException::forPath($path, $reason)`. Update any
  `catch` clauses and direct factory calls.
- **OGC interface**: `WmsHandler` and `WfsHandler` now implement
  `OgcHandlerInterface`. Custom handlers should follow suit.
- **REST API resources**: `show`, `layers` and `layer` endpoints now go
  through Laravel `JsonResource` classes. The wire shape is unchanged
  (`{ "data": ... }`).
- **Termwind output**: `mapserver:layers` and `mapserver:validate` now
  render via Termwind. Plain CI parsing should switch to
  `mapserver:layers --json`.
- **Filament 5 plugin**: add `MapServerPlugin::make()` to your
  `PanelProvider` if you want the Map Viewer page and widgets.

## Composer constraints

- PHP `^8.5`, Laravel `^12.0 | ^13.0`, MapServer 8.4 with the SWIG
  binding `php_mapscriptng.so`.
- Filament `^5.0` is required only when registering the plugin.
