# Testing

## Run the suite

```bash
composer test               # Pest 3
composer test-coverage      # with coverage
composer analyse            # PHPStan level 9
composer format             # Laravel Pint
composer ci                 # format-check + analyse + test
```

## Tests that need MapScript

Any test that touches a real `mapObj` (e.g. rendering, layer manager
against a `.map` file) is gated by:

```php
->skip(
    fn () => ! extension_loaded('mapscript'),
    'MapScript extension not loaded',
);
```

When the extension is missing the test is skipped, never failed. Run the
Docker test container to exercise the full suite:

```bash
docker compose run --rm test
```

## Architecture tests

`tests/Arch/ArchTest.php` pins the package's structural rules:

- `declare(strict_types=1)` in every source file.
- DTOs in `Data/` are `final readonly`.
- Enums in `Enums/` are backed string enums.
- Exceptions in `Exceptions/` extend `MapServerException`.
- Contracts in `Contracts/` are interfaces.
- Services / controllers are `final`.
- `dd()`, `dump()`, `var_dump()`, `print_r()` and friends are forbidden.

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
