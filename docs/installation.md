# Installation

## Requirements

| Component  | Version             |
|------------|---------------------|
| PHP        | ^8.5 (CI: 8.5 and 8.6, NTS) |
| Laravel    | ^12.0 \| ^13.0 (CI: both) |
| MapServer  | 8.4 with the SWIG PHP binding `php_mapscriptng.so`, built against the PHP you run |
| Composer   | 2.x                 |
| Filament   | ^5.0 (optional, for admin plugin) |

## Install via Composer

```bash
composer require offline-agency/laravel-mapserver
```

## Run the installer

```bash
php artisan mapserver:install
```

The installer:

1. Publishes the config file to `config/mapserver.php`.
2. Creates the temp directory at `storage/mapserver/tmp`.
3. Reports whether the `php_mapscript` extension is loaded.

Re-run with `--force` to overwrite an existing config file.

## MapScript extension

The package degrades gracefully when `php_mapscript` is missing — a log
warning is emitted and rendering features throw
`ExtensionNotLoadedException` on first use. For a complete installation
guide (Docker, native, troubleshooting) see
[`docs/mapscript-setup.md`](https://github.com/offline-agency/laravel-mapserver/blob/main/docs/mapscript-setup.md).

For local development, the bundled `Dockerfile` is the fastest path:

```bash
docker compose run --rm test
```
