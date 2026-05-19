## v0.0.1 (2026-05-19)

### [0.0.1](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.0...v0.0.1) (2026-05-19)



# Changelog

All notable changes to `laravel-mapserver` will be documented in this file.

## v1.0.0 - Unreleased

### Added

- Multi-map connection manager (`MapServerManager`) with Laravel Manager pattern
- Map rendering service (`MapRenderer`) with support for full map, single layer, legend, scalebar, and reference map
- Layer management service (`LayerManager`) with enable/disable/toggle/filter operations
- OGC WMS/WFS endpoint handlers with automatic `owsDispatch` integration
- Configurable HTTP routes for WMS, WFS, map, and legend endpoints
- Backed string enums for MapScript constants (`LayerType`, `ConnectionType`, `ImageMode`, `MapUnit`, `Status`, `OutputFormatType`)
- Immutable readonly DTOs (`BoundingBox`, `MapImage`, `LayerInfo`, `Projection`, `OutputFormat`)
- Exception hierarchy with named static constructors
- Service contracts (`MapRendererInterface`, `LayerManagerInterface`, `MapFileLoaderInterface`)
- `MapServer` facade and `mapserver()` helper function
- Laravel service provider with automatic config merging and conditional route registration
- Pest architecture tests enforcing coding standards
- GitHub Actions CI workflow
