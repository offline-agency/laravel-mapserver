# Testing

## Run the suite

```bash
composer test               # Pest
composer test-coverage      # with coverage
composer analyse            # Larastan level 10
composer format             # Laravel Pint
composer ci                 # format-check + analyse + test
```

## Tests that need MapScript

Any test that touches a real `mapObj` (rendering, the layer manager against a
`.map` file, OGC dispatch) is gated by:

```php
->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded',
);
```

Without the extension those tests are skipped. With it, nothing is skipped:
the paths for a missing extension are exercised by binding
`MapScriptExtension` to `new MapScriptExtension(false)` in the container,
in the same run. Run the full suite in the Docker container:

```bash
docker compose run --rm test
```

`tests/Native/` holds the tests that only make sense against the real
binding:

- `RenderingTest`: renders `tests/Fixtures/render.map` and checks PNG
  format, size and pixel colours, plus the missing/broken mapfile errors.
- `MapScriptBindingTest`: checks `stubs/mapscript.stub` (what Larastan
  analyses against) and the enum ↔ `MS_*` constant mappings against the
  extension loaded in the process.

## Coverage

CI runs, on every PHP/Laravel row that has Pest:

```bash
vendor/bin/pest --parallel --processes=2 --coverage --min=100 \
  --coverage-clover=build/coverage/clover.xml
php scripts/ci/check-clover.php build/coverage/clover.xml src
vendor/bin/pest --parallel --processes=4
```

`check-clover.php` fails unless every PHP file under `src/` is in the report
and `coveredstatements == statements` (with `statements > 0`) for each file
and for the project, so rounding cannot hide an uncovered line. The second
run uses a different process count to catch tests that share files between
workers. The coverage driver is PCOV (a pinned commit on PHP 8.6, where no
PCOV or Xdebug release builds yet). The Clover report is uploaded as a
workflow artifact.

Type coverage (`composer test-type-coverage`) is a separate check and is
not part of the line coverage gate.

## Static analysis

`phpstan.neon` runs Larastan at level 10 on `src/` with no baseline and no
ignored errors. PHPStan bundles stubs for the old pre-SWIG `php_mapscript`
extension, which do not match the MapServer 8 binding; `stubs/mapscript.stub`
is loaded through `scanFiles` and replaces them. Its signatures are verified
against the loaded binding by `tests/Native/MapScriptBindingTest.php`.

## Consumer smoke test

```bash
scripts/ci/consumer-smoke.sh "$PWD" '^13.35' '^11.6'
```

installs the package into a temporary Composer project through a path
repository, then checks Laravel package discovery, boots the application
with the discovered provider, renders a fixture natively, answers a WMS
GetCapabilities and checks the `WmsUrlBuilder` / `WmtsUrlBuilder` /
`ConnectionType` surface that applications use. It needs no Pest, so CI
runs it on every row, including PHP 8.6 with Laravel 12.

## Architecture tests

`tests/Arch/ArchTest.php` pins the package's structural rules:

- `declare(strict_types=1)` in every source file.
- DTOs in `Data/` are `final readonly`.
- Enums in `Enums/` are backed string enums.
- Exceptions in `Exceptions/` extend `MapServerException`.
- Contracts in `Contracts/` are interfaces.
- Services / controllers are `final`.
- `dd()`, `dump()`, `var_dump()`, `print_r()` and friends are forbidden.

`tests/Unit/SourceLintTest.php` runs `php -l` on every file under `src/`, so
a file PHP cannot compile (such as a method declared twice) fails the suite
even if no test loads it.

## Writing tests for consumers

Resolve services via the container or facade:

```php
use OfflineAgency\LaravelMapserver\Facades\MapServer;

it('renders a map', function () {
    config()->set('mapserver.maps.main.mapfile', __DIR__.'/fixtures/test.map');

    $image = MapServer::renderer('main')->render();

    expect($image->bytes)->not->toBeEmpty();
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript not loaded');
```
