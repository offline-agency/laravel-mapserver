<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Events\MapRendered;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;

/*
 * MapRenderer against the real binding: caching, projection and output format
 * overrides, legend/scalebar/reference map, and the MapScript error paths.
 * Every variant is a per-test copy of tests/Fixtures/render.map in a unique
 * temporary directory, so the suite stays safe under --parallel.
 */

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir().'/mapserver-renderer-'.getmypid().'-'.bin2hex(random_bytes(6));
    mkdir($this->tempDir);

    /**
     * Copy render.map with another IMAGETYPE and extra top-level blocks.
     */
    $this->variant = function (string $imageType = 'png24', string $extra = ''): MapFileLoader {
        $source = (string) file_get_contents(__DIR__.'/../Fixtures/render.map');
        $source = str_replace('IMAGETYPE "png24"', 'IMAGETYPE "'.$imageType.'"', $source);
        $source = (string) preg_replace('/END\s*$/', $extra."\nEND\n", $source);

        $path = $this->tempDir.'/variant-'.bin2hex(random_bytes(4)).'.map';
        file_put_contents($path, $source);

        return (new MapFileLoader)->load($path);
    };

    /**
     * Turn the polygon blue on the in-memory map object (not part of any cache key).
     */
    $this->paintBlue = function (MapFileLoader $loader): void {
        $loader->getMapObj()->getLayer(0)->getClass(0)->getStyle(0)->color->setRGB(0, 0, 255);
    };
});

afterEach(function () {
    foreach (glob($this->tempDir.'/*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($this->tempDir);
});

it('serves a cached render without drawing again until the cache key changes', function () {
    Event::fake([MapRendered::class]);
    $loader = ($this->variant)();
    $renderer = new MapRenderer($loader, cacheEnabled: true, cacheTtl: 60);

    $first = $renderer->render();
    ($this->paintBlue)($loader);
    $cached = $renderer->render();

    expect($cached->bytes)->toBe($first->bytes)
        ->and(Png::decode($cached->bytes)->rgb(8, 24))->toBe([255, 0, 0]);
    Event::assertDispatchedTimes(MapRendered::class, 1);

    // A different size is a different cache key: MapServer draws again,
    // now with the blue polygon.
    $resized = $renderer->setSize(32, 24)->render();
    $png = Png::decode($resized->bytes);

    expect([$png->width, $png->height])->toBe([32, 24])
        ->and($png->rgb(4, 12))->toBe([0, 0, 255]);
    Event::assertDispatchedTimes(MapRendered::class, 2);

    // Without the cache the change is visible immediately (the shared map
    // object keeps the 32x24 size of the previous draw).
    expect(Png::decode((new MapRenderer($loader))->render()->bytes)->rgb(4, 12))->toBe([0, 0, 255]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('keys the render cache on the layer statuses', function () {
    $loader = ($this->variant)();
    $renderer = new MapRenderer($loader, cacheEnabled: true, cacheTtl: 60);

    $withLayer = Png::decode($renderer->render()->bytes);
    $loader->getMapObj()->getLayer(0)->status = 0;
    $withoutLayer = Png::decode($renderer->render()->bytes);

    expect($withLayer->rgb(8, 24))->toBe([255, 0, 0])
        ->and($withoutLayer->rgb(8, 24))->toBe([255, 255, 255]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('applies a projection override to the map before drawing', function () {
    $loader = ($this->variant)();

    $image = (new MapRenderer($loader))->setProjection(new Projection('EPSG:3857'))->render();

    expect($loader->getMapObj()->getProjection())->toContain('epsg:3857')
        ->and(Png::decode($image->bytes)->rgb(8, 24))->toBe([255, 0, 0]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('selects an output format override before drawing', function () {
    $loader = (new MapFileLoader)->load((string) realpath(__DIR__.'/../Fixtures/render.map'));

    $image = (new MapRenderer($loader))->setOutputFormat(OutputFormatType::JPEG)->render();

    expect($image->format)->toBe(OutputFormatType::JPEG)
        ->and($image->mimeType)->toBe('image/jpeg')
        ->and(getimagesizefromstring($image->bytes))->toMatchArray([0 => 64, 1 => 48, 'mime' => 'image/jpeg']);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('derives the image format from the map output format', function (string $imageType, OutputFormatType $format, string $mimeType, string $magic) {
    $image = (new MapRenderer(($this->variant)($imageType)))->render();

    expect($image->format)->toBe($format)
        ->and($image->mimeType)->toBe($mimeType)
        ->and(substr($image->bytes, 0, strlen($magic)))->toBe($magic);
})->with([
    'jpeg' => ['jpeg', OutputFormatType::JPEG, 'image/jpeg', "\xFF\xD8\xFF"],
    'svg' => ['svg', OutputFormatType::SVG, 'image/svg+xml', '<?xml'],
    'pdf' => ['pdf', OutputFormatType::PDF, 'application/x-pdf', '%PDF'],
    'png8' => ['png8', OutputFormatType::PNG8, 'image/png; mode=8bit', "\x89PNG"],
])->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('draws the legend as an image of the map output format', function (bool $cacheEnabled) {
    $loader = ($this->variant)();
    $renderer = new MapRenderer($loader, cacheEnabled: $cacheEnabled, cacheTtl: 60);

    $legend = $renderer->legend();
    $png = Png::decode($legend->bytes);

    expect($legend->format)->toBe(OutputFormatType::PNG)
        ->and($legend->mimeType)->toBe('image/png')
        ->and($png->width)->toBeGreaterThan(0)
        ->and($png->height)->toBeGreaterThan(0);

    // The legend shows the red class swatch.
    $red = false;
    for ($x = 0; $x < $png->width && ! $red; $x++) {
        for ($y = 0; $y < $png->height && ! $red; $y++) {
            $red = $png->rgb($x, $y) === [255, 0, 0];
        }
    }
    expect($red)->toBeTrue();

    ($this->paintBlue)($loader);
    expect($renderer->legend()->bytes === $legend->bytes)->toBe($cacheEnabled);
})->with(['uncached' => false, 'cached' => true])
    ->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('draws the scalebar as a PNG', function (bool $cacheEnabled) {
    $renderer = new MapRenderer(($this->variant)(), cacheEnabled: $cacheEnabled, cacheTtl: 60);

    $scalebar = $renderer->scalebar();
    $png = Png::decode($scalebar->bytes);

    expect($scalebar->format)->toBe(OutputFormatType::PNG)
        ->and($png->width)->toBeGreaterThan($png->height)
        ->and($renderer->scalebar()->bytes)->toBe($scalebar->bytes);
})->with(['uncached' => false, 'cached' => true])
    ->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('draws the reference map from the REFERENCE block', function (bool $cacheEnabled) {
    // The reference image: the fixture itself rendered at 32x24.
    $referenceImage = $this->tempDir.'/reference.png';
    file_put_contents($referenceImage, (new MapRenderer(($this->variant)()))->render(null, 32, 24)->bytes);

    $loader = ($this->variant)('png24', <<<MAP
          REFERENCE
            STATUS ON
            IMAGE "{$referenceImage}"
            SIZE 32 24
            EXTENT 0 0 64 48
            COLOR -1 -1 -1
            OUTLINECOLOR 0 0 255
          END
        MAP);

    $reference = (new MapRenderer($loader, cacheEnabled: $cacheEnabled, cacheTtl: 60))->referenceMap();
    $png = Png::decode($reference->bytes);

    expect($reference->format)->toBe(OutputFormatType::PNG)
        ->and([$png->width, $png->height])->toBe([32, 24])
        // the reference image content (red left half) with the blue extent outline
        ->and($png->rgb(8, 12))->toBe([255, 0, 0])
        ->and($png->rgb(0, 0))->toBe([0, 0, 255]);
})->with(['uncached' => false, 'cached' => true])
    ->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('wraps a MapScript drawing failure in a RenderException', function () {
    $loader = ($this->variant)('png24', <<<'MAP'
          LAYER
            NAME "missing_data"
            TYPE POLYGON
            STATUS ON
            DATA "/nonexistent/mapserver-coverage-shape"
            CLASS
              STYLE
                COLOR 0 0 0
              END
            END
          END
        MAP);

    expect(fn () => (new MapRenderer($loader))->render())
        ->toThrow(RenderException::class, 'msShapefileOpen');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('wraps a legend failure in a RenderException', function () {
    // MVT has no raster renderer: MapServer cannot create the legend image.
    expect(fn () => (new MapRenderer(($this->variant)('mvt')))->legend())
        ->toThrow(RenderException::class, 'msDrawLegend');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('wraps a scalebar failure in a RenderException', function () {
    expect(fn () => (new MapRenderer(($this->variant)('svg')))->scalebar())
        ->toThrow(RenderException::class, 'Outputformat not supported for scalebar');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('wraps a missing REFERENCE block in a RenderException', function () {
    expect(fn () => (new MapRenderer(($this->variant)()))->referenceMap())
        ->toThrow(RenderException::class, 'msDrawReferenceMap');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
