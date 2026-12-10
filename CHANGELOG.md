# Changelog

From the release after v0.0.7, releases are cut by the `release` job of
`.github/workflows/ci.yml` (`offline-agency/conventional-release-action`)
on pushes to `main`, only after every CI job passed on that commit. The
release notes are published on the
[GitHub Releases](https://github.com/offline-agency/laravel-mapserver/releases)
page; this file is no longer updated by the release process. Commits that
are only `docs`, `test`, `ci`, `chore`, `style` or `build` do not produce a
release.

## v0.0.7 (2026-07-02)

### [0.0.7](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.6...v0.0.7) (2026-07-02)


### Bug Fixes

* wfs handler ([e21dcd7](https://github.com/offline-agency/laravel-mapserver/commit/e21dcd772f638d12df194afb800011056f6559b3))



## v0.0.6 (2026-07-01)

### [0.0.6](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.5...v0.0.6) (2026-07-01)


### Bug Fixes

* temporarily removed log spam for missing extension. ([afd24a6](https://github.com/offline-agency/laravel-mapserver/commit/afd24a6d515bbc872c2ace79f6d44e0f95e8688c))



## v0.0.5 (2026-06-26)

### [0.0.5](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.4...v0.0.5) (2026-06-26)


### Bug Fixes

* wfshandler for CDU in selection on map. ([3aa37c6](https://github.com/offline-agency/laravel-mapserver/commit/3aa37c6d50861f0ef6ee3a1f87513474827b15ec))



## v0.0.4 (2026-06-25)

### [0.0.4](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.3...v0.0.4) (2026-06-25)


### Bug Fixes

* imgs returning error. ([6e959a1](https://github.com/offline-agency/laravel-mapserver/commit/6e959a12e9afa783bdda3572604845c01df6909e))



## v0.0.3 (2026-05-19)

### [0.0.3](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.2...v0.0.3) (2026-05-19)


### Tests

* **services:** expand LayerManager, MapIntrospector, WmsHandler and WfsHandler coverage ([a10f7e6](https://github.com/offline-agency/laravel-mapserver/commit/a10f7e6d5e13c2f0448027fe243e4ddb38658f52))
* expand contracts, data, filament, http and feature suites ([d2f5701](https://github.com/offline-agency/laravel-mapserver/commit/d2f570195f3e3c6611e29980d2b56be2d8ea4616))


### Continuous Integration

* build and install MapScript in unit test job ([86dea98](https://github.com/offline-agency/laravel-mapserver/commit/86dea98e6e8626b08a17db3113ef7d3673ccdaef))



## v0.0.2 (2026-05-19)

### [0.0.2](https://github.com/offline-agency/laravel-mapserver/compare/v0.0.1...v0.0.2) (2026-05-19)


### Tests

* cross 1000 passing tests with namespace/invariants suites ([91d12d0](https://github.com/offline-agency/laravel-mapserver/commit/91d12d0241ebe9192397f534c7ffb2996dee9e54))
* deepen controller, openapi, and composer-shape coverage to 1077 ([fac65f1](https://github.com/offline-agency/laravel-mapserver/commit/fac65f11a093d23c2db98071c381768cfba51bd7))
* increase coverage from 235 to 658 tests across the package ([b3874e5](https://github.com/offline-agency/laravel-mapserver/commit/b3874e5caa1f21ebfc3da953cbe6ba4a5e99d117))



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
