# Layer management

`LayerManager` exposes the layers of a loaded mapfile as `LayerInfo` DTOs.

## Inspect layers

```php
$layers = app(MapServerManager::class)->layers('main');

$layers->count();                        // total
$layers->all();                          // Collection<int, LayerInfo>
$layers->find('roads');                  // ?LayerInfo
$layers->findOrFail('roads');            // LayerInfo or LayerNotFoundException
```

`LayerInfo` carries `name`, `type` (`LayerType` enum), `status`, `index`,
optional connection metadata, extent, projection, opacity, scale denoms,
class count and arbitrary metadata.

## Toggle, filter, change data

```php
$layers->enable('roads', 'buildings');
$layers->disable('debug');
$layers->toggle('parks');
$layers->setFilter('roads', "'[type]' = 'highway'");
$layers->setData('parcels', 'parcels.shp');
```

Each toggle dispatches `LayerToggled`:

```php
Event::listen(LayerToggled::class, fn ($event) => Log::info('layer toggle', [
    'connection' => $event->connection,
    'layer'      => $event->layerName,
    'enabled'    => $event->enabled,
]));
```

## REST equivalents

```bash
GET   /mapserver/api/maps/{connection}/layers
GET   /mapserver/api/maps/{connection}/layers/{name}
PATCH /mapserver/api/maps/{connection}/layers/{name}
```

See [REST API](rest-api.md) for the request/response shapes.
