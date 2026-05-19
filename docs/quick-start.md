# Quick start

This page walks you from a fresh install to a rendered map image.

## 1. Point at a mapfile

```dotenv
MAPSERVER_DEFAULT=main
MAPSERVER_MAPFILE=/var/www/maps/default.map
```

## 2. Render with the facade

```php
use OfflineAgency\LaravelMapserver\Facades\MapServer;

$image = MapServer::renderer()->render(width: 800, height: 600);

return $image->toResponse();
```

## 3. Render via a controller

```php
public function map(\OfflineAgency\LaravelMapserver\MapServerManager $manager)
{
    return $manager->renderer()->render()->toResponse();
}
```

## 4. List layers from Artisan

```bash
php artisan mapserver:layers
php artisan mapserver:layers main --json
```

## 5. Enable the REST API and OGC routes

```dotenv
MAPSERVER_API_ENABLED=true
MAPSERVER_OGC_ENABLED=true
```

```bash
curl http://localhost/mapserver/api/maps
curl 'http://localhost/mapserver/wms?SERVICE=WMS&REQUEST=GetCapabilities'
```

## 6. Mount the Filament page (optional)

```php
// app/Providers/Filament/AdminPanelProvider.php
->plugins([
    \OfflineAgency\LaravelMapserver\Filament\MapServerPlugin::make(),
])
```
