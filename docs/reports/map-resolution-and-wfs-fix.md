# laravel-mapserver: WfsHandler fatal, MAP_RESOLUTION (S15), release prep

Written for: whoever reviews the branch and tags the release.

Branch `fix/wfs-loader-and-map-resolution`, from `main` (`cbb714d`). `v0.0.7` is `ce2d4ef`; `main` is 2 commits ahead of it, so both would ship with this release: `abc7387` (CHANGELOG for v0.0.7, docs only) and `cbb714d` ("masked wms servers": legacy output-format ids 7 and 9 map to PNG8, `WmsUrlBuilder` no longer doubles `?`, both Dockerfiles build with `-DWITH_CLIENT_WMS=ON`). Not pushed, not tagged, nothing published. Pint and PHPStan ran on the host with Herd PHP 8.5.13 (the package needs `^8.5`); tests ran with `docker compose run --rm test`.

| Item | Commit | Result |
|---|---|---|
| 1. duplicate `resolveLoader()` | `ea0d810` | Fixed. The class loads; WFS GetCapabilities, GetFeature and `map=` are served in Docker. |
| 2. `MAP_RESOLUTION` | `f988414` | Applied the S15 patch (it applied cleanly with `git apply --check`, no adaptation) plus one extra cache test. |
| 3. release prep | `c865dd5` | `CHANGELOG.md` entry (v0.0.8, unreleased) and `UPGRADING.md` note. No version bump, no tag. |

## 1. Duplicate `resolveLoader()`
- **Origin:** `3aa37c6` (2026-06-26, v0.0.5, "wfshandler for CDU in selection on map") added a documented copy typed `MapFileLoaderInterface`. `e21dcd7` (2026-07-02, v0.0.7, other author) added a second copy typed `MapFileLoader`, and the merge `ce2d4ef` kept both. The merge also left the `dispatch()` docblock stranded above the first copy's docblock.
- **Difference:** only the return type (`MapFileLoader` vs `MapFileLoaderInterface`); the bodies are identical. Kept the interface-typed copy (it is what `WmsHandler` uses and what `$this->loader` actually is); restored the `dispatch()` docblock.
- **Is v0.0.7 able to serve WFS? No.** PHP refuses the class at compile time (`Cannot redeclare ...WfsHandler::resolveLoader()`), so GetCapabilities, GetFeature and the `mapserver.wfs` route all fail; v0.0.5 and v0.0.6 have one copy and load. WMS is not affected (WmsHandlerTest ran on the pristine tree). **If SeTe production runs v0.0.7 of this service, the Author MVT proxy (`SERVICE=WFS`) is broken today**; whether production runs it is not known from here.
- **Tests:** `tests/Feature/WfsDispatchTest.php` (new fixture `wfs-features.map`): the method is declared once, GetCapabilities, GetFeature (2 features) and a `map=` file inside / outside the mapfile root are served. The existing 26 `WfsHandlerTest` cases, which could never run, pass.

## 2. `MAP_RESOLUTION`
Cause (from batch 5): MapServer's `OWSDispatch` (8.4) ignores `MAP_RESOLUTION`, `DPI`, `RESOLUTION` and `FORMAT_OPTIONS=dpi:N`; the factory passed the parameter through but nothing read it. `WmsHandler` now sets `$map->resolution` from a validated value (36 to 1200, else ignored) before dispatch and restores it in `finally` (the default loader's map is shared). `WmsGetMapTileCache::buildKey()` includes `RESOLUTION:`. No general pass-through.
- **Tests (8, Docker):** label ~2.8× taller at 200 and ~5.6× at 400 on the same extent and image size; resolution restored for the next request; nonsense, `DPI` and `FORMAT_OPTIONS` ignored; screen and print keys differ; **with a real array-store tile cache a request at another resolution never gets a cached image and each is served from its own entry** (added here). Plus 18 unit cases for `RequestedResolution`.
- **They fail without the fix** (src reverted, new class kept): 3 fail (label height, key, cache reuse).

## 3. Release prep
Changelog and upgrade note cover the WFS fix, `MAP_RESOLUTION`, the cache-key change and `cbb714d`. Upgrade note: flush the GetMap tile cache (optional: old keys are just never read), expect larger labels from clients that already send `MAP_RESOLUTION`, check `DEFRESOLUTION == RESOLUTION` in the mapfile, redeploy the MapServer service after bumping the pin.

## Quality checks
| | Baseline | Item 1 | Item 2 / final |
|---|---|---|---|
| Docker suite | **does not start** (`Cannot redeclare`, exit 255) | 83 failed / 13 skipped / 1609 passed | 83 failed / 13 skipped / 1635 passed (+26 new tests) |
| PHPStan level 9 | 7 errors | 5 | 5 (all pre-existing, none new) |
| Pint | passed | passed | passed |

PHPStan's 5: `MapServerServiceProvider.php:85` (mixed cast), `WfsHandler.php:55` and `WmsHandler.php:125` (mixed cast), `WfsHandler.php:83` and `WmsHandler.php:69` (`getMapObj()` is `@internal` and not on `MapFileLoaderInterface`). The two in the changed handlers are not fixed: removing them means changing the contract or the handlers' constructor type (breaking), or a behaviour change in how `REQUEST` is read, which is outside the three items. This departs from "fix every issue in the changed files" on purpose.

## The 83 remaining failures (none caused by these changes)
Checked by running each class on the pristine tree (before) and on the fixed tree (after): 59 fail identically in both; 13 could not run at all before (the fatal) and are classified here.
| Tests | Cause |
|---|---|
| WmsHandlerTest (26) | stale: builds `new WmsHandler($loader, $factory)`, the constructor now needs a `WmsGetMapTileCache` (`ArgumentCountError`) |
| LayerAttributesTest (37) | fixture `layer-attrs.map` uses `OPACITY` in a layer, which MapServer 8.4 rejects (`loadLayer(): Unknown identifier`) |
| ApiEndpointsTest (3) | the 3 known: API routes answer 500 (cause not investigated) |
| MapIntrospectorTest (2), MinimalMapTest (1) | `ErrorException` from `#[\NoDiscard]` on `classes()` (PHP 8.5) where the test ignores the result / expects `LayerNotFoundException` |
| TestMapIntrospectorTest (1) | extent comes back null for the fixture |
| ContainerResolutionTest (2) | stale: expects a fresh `LayerManager`/`MapIntrospector` per resolve, the provider binds singletons |
| OgcHandlerServiceTest (2), ServiceShapeTest (4), ServiceSignatureTest (2) | stale: pin the handlers to 2 constructor parameters typed `MapFileLoader`; `WmsHandler` has 4 and the property is `MapFileLoaderInterface` (WfsHandler: only the type) |
| ServiceSourceTest (3) | convention test vs code: inline `config()` in both `resolveLoader()` copies (`3aa37c6`/WMS) and the binary-safe `getStdoutBufferBytes()` in WmsHandler |

## Parked
- The package contract does not declare `getMapObj()` (PHPStan); the handlers' loader type is wider than what they need.
- Several stale or failing tests above are older than this work (tests of 2026-05-19) and deserve their own pass.
- `ApiEndpointsTest` 500s were not diagnosed.
- Author side: `composer.json` still points at the vcs repo at v0.0.7 (the main tree's path-repo edit is uncommitted); bump the pin after the tag.
