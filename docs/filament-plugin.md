# Filament plugin

The package ships an optional Filament 5 plugin. It is **off by default**
— installing the package does not change your Filament panel until you
register the plugin.

## Install

```bash
composer require filament/filament:^5.0
```

Register the plugin inside your `PanelProvider`:

```php
use OfflineAgency\LaravelMapserver\Filament\MapServerPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugins([
            MapServerPlugin::make(),
        ]);
}
```

## What you get

| Surface | Class | Description |
|---------|-------|-------------|
| Page    | `Filament\Pages\MapViewer` | Lists configured connections and the default one |
| Widget  | `Filament\Widgets\MapPreviewWidget` | Shows default connection, mapfile path, extension status |
| Widget  | `Filament\Widgets\LayerStatsWidget` | Total/enabled layer counts and per-type breakdown |
| Widget  | `Filament\Widgets\OgcRequestsWidget` | WMS/WFS endpoint paths and whether OGC is enabled |

## Customisation

The widgets read their data from the `MapServerManager` singleton, so any
binding override in your app's container automatically flows through.

To replace a view, publish them with:

```bash
php artisan vendor:publish --tag=mapserver-views
```

and edit the files in `resources/views/vendor/mapserver/filament/`.
