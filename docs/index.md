# Laravel MapServer

Modern Laravel integration for the [MapServer](https://mapserver.org/) SWIG
MapScript API. Render maps, manage layers, serve OGC WMS/WFS endpoints,
expose a REST API, and manage everything from an optional Filament 5 admin
panel — all from idiomatic, strongly-typed PHP.

## Highlights

- PHP 8.5/8.6 + Laravel 12/13.
- Wraps MapScript 8.4+ behind DTOs, enums, contracts and services — no raw
  `mapObj` escapes the package.
- REST API: list connections, inspect layers, render images, toggle layer
  state via PATCH.
- OGC: drop-in WMS/WFS endpoints backed by MapServer's `OWSDispatch`.
- Filament 5 plugin with a Map Viewer page and three widgets.
- Termwind Artisan output and a one-shot `mapserver:install` command.
- CI on PHP 8.5/8.6 and Laravel 12/13 with a native MapServer build: Pest in parallel with 100% line coverage, Larastan level 10, Pint.

## Quick install

```bash
composer require offline-agency/laravel-mapserver
php artisan mapserver:install
```

See [Installation](installation.md) for the full path, including
`php_mapscript` setup on Docker and bare metal.
