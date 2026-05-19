# Map rendering

The `MapRenderer` service handles image generation. Resolve it via the
manager or contract:

```php
use OfflineAgency\LaravelMapserver\MapServerManager;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;

$renderer = app(MapServerManager::class)->renderer('main');
// or
$renderer = app(MapRendererInterface::class);
```

## Render a full map

```php
$image = $renderer->render(
    extent: new BoundingBox(-180, -90, 180, 90),
    width: 1024,
    height: 768,
);

$image->toResponse();    // Illuminate\Http\Response with the correct Content-Type
$image->toBase64();      // PNG-encoded body as base64
$image->toDataUri();     // data:image/png;base64,...
```

## Render a single layer

```php
$image = $renderer->renderLayer('roads');
```

## Legend

```php
$legend = $renderer->legend();
```

## Output formats

`OutputFormat` exposes static constructors for the common formats:

```php
use OfflineAgency\LaravelMapserver\Data\OutputFormat;

OutputFormat::png();
OutputFormat::jpeg(quality: 90);
OutputFormat::svg();
OutputFormat::geotiff();
```

## Events

`MapRendered` is dispatched after each successful render with the
bounding box and timing in milliseconds. Listen for it to log rendering
performance:

```php
Event::listen(MapRendered::class, function (MapRendered $event) {
    Log::info('Map rendered', ['ms' => $event->durationMs]);
});
```
