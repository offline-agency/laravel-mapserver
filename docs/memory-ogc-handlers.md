# OGC handlers, MAP_RESOLUTION, release state

## WfsHandler fatal (fixed on `fix/wfs-loader-and-map-resolution`, `ea0d810`)
- v0.0.7 declared `WfsHandler::resolveLoader()` twice: `3aa37c6` (v0.0.5, interface-typed) + `e21dcd7` (v0.0.7, `MapFileLoader`-typed), both kept by the merge `ce2d4ef`. Compile-time fatal: **v0.0.7 cannot serve any WFS request**; v0.0.5/0.0.6 can. Kept the interface-typed copy.

## MAP_RESOLUTION (`f988414`)
- MapServer's `OWSDispatch` ignores `MAP_RESOLUTION`/`DPI`/`RESOLUTION`/`FORMAT_OPTIONS`. `WmsHandler::dispatch()` sets `$map->resolution` from `Support\RequestedResolution` (36..1200, else ignored) and restores it in `finally` (the default loader's map is shared). Only this parameter; no general pass-through.
- `WmsGetMapTileCache::buildKey()` has a `RESOLUTION:` part (invalid values count as none). Old cache keys are simply never read again.
- Label height scales by `RESOLUTION / DEFRESOLUTION` of the mapfile (Author's mapfiles: 72/72).

## How to run
- Tests (MapScript only in Docker): `docker compose run --rm test` (first run builds the image, ~minutes). One file: `docker compose run --rm test vendor/bin/pest tests/Feature/WmsMapResolutionTest.php`.
- Pint and PHPStan on the HOST (the container's Pint lowercases `msIO_*`): `PHP="/Users/adeade/Library/Application Support/Herd/bin/php"; "$PHP" vendor/bin/pint --test; "$PHP" vendor/bin/phpstan analyse --memory-limit=512M` (Herd 8.5.13 satisfies `^8.5`).
- No GD in the image: tests read PNG alpha directly (see `drawnHeight()` in `WmsMapResolutionTest`).

## State
- Suite: 83 failed / 13 skipped / 1635 passed, all failures pre-existing (stale tests, a fixture MapServer 8.4 rejects, PHP 8.5 `#[NoDiscard]`); PHPStan 5 pre-existing errors; Pint clean. Details: `docs/reports/map-resolution-and-wfs-fix.md`.
- Release: text prepared (`CHANGELOG.md` v0.0.8 unreleased, `UPGRADING.md`). Not tagged, not pushed. `main` carries `cbb714d` (masked WMS, ids 7/9 -> PNG8) past v0.0.7; it ships with this release.
- Left for a human: review, merge, tag v0.0.8, publish, bump the pin in Author, redeploy the MapServer service.
