# CLAUDE.md

## Project Rules
- Do not add Co-Authored-By trailers to git commits
- Always run `composer test` before committing
- Run `composer analyse` (PHPStan level 9) and fix all issues before committing
- Run `composer format` (Pint) before committing
- Write Pest tests for every public method
- Use PHP 8.5 features where they improve readability (pipe operator, clone with, #[\NoDiscard])
- All classes must be strictly typed with `declare(strict_types=1);`
- Use readonly classes/properties for immutable data objects
- Prefer enums over constants for finite sets of values
- All MapScript extension calls must be wrapped in try/catch with domain-specific exceptions
- Never expose raw `mapObj`, `layerObj`, etc. to consumers; always wrap in DTO/service layer

## Testing
- `composer test` runs Pest test suite
- `composer test-coverage` generates coverage report
- Tests that require the `php_mapscript` extension must be marked with `->skip(fn () => !extension_loaded('mapscript'), 'MapScript extension not loaded')`

## Commands
- `composer format` - Laravel Pint
- `composer analyse` - PHPStan level 9
- `composer test` - Pest tests

## Docker (full integration tests)
- `docker compose run --rm test` - Runs all tests with MapScript extension loaded (0 skipped)
- `docker compose run --rm shell` - Opens a shell in the container for debugging
- `docker build -t laravel-mapserver .` - Builds dev image with PHP 8.5 + MapServer 8.4 SWIG
- `docker build -f docker/Dockerfile -t myapp .` - Builds production multi-stage FPM image

## Documentation
- `docs/mapscript-setup.md` - Full MapScript installation guide (Docker, native, compilation, troubleshooting)
