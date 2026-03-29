<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../../Fixtures/test.map');
    $this->renderer = new MapRenderer($this->loader);
});

it('renders a map and returns a MapImage', function () {
    $image = $this->renderer->render();

    expect($image)->toBeInstanceOf(MapImage::class)
        ->and($image->bytes)->not->toBeEmpty()
        ->and($image->width)->toBeGreaterThan(0)
        ->and($image->height)->toBeGreaterThan(0)
        ->and($image->mimeType)->not->toBeEmpty();
});

it('renders with custom size', function () {
    $image = $this->renderer->setSize(400, 300)->render();

    expect($image->width)->toBe(400)
        ->and($image->height)->toBe(300);
});

it('renders with custom extent', function () {
    $extent = new BoundingBox(minX: -10.0, minY: -10.0, maxX: 10.0, maxY: 10.0);
    $image = $this->renderer->setExtent($extent)->render();

    expect($image)->toBeInstanceOf(MapImage::class)
        ->and($image->bytes)->not->toBeEmpty();
});

it('renders with extent passed to render()', function () {
    $extent = new BoundingBox(minX: -50.0, minY: -50.0, maxX: 50.0, maxY: 50.0);
    $image = $this->renderer->render(extent: $extent);

    expect($image)->toBeInstanceOf(MapImage::class);
});

it('renders with custom size passed to render()', function () {
    $image = $this->renderer->render(width: 320, height: 240);

    expect($image->width)->toBe(320)
        ->and($image->height)->toBe(240);
});

it('gets the map extent', function () {
    $extent = $this->renderer->getExtent();

    expect($extent)->toBeInstanceOf(BoundingBox::class)
        ->and($extent->minX)->toBe(-180.0)
        ->and($extent->maxX)->toBe(180.0);
});

it('renders a single layer', function () {
    $image = $this->renderer->renderLayer('test_layer');

    expect($image)->toBeInstanceOf(MapImage::class)
        ->and($image->bytes)->not->toBeEmpty();
});

it('throws LayerNotFoundException for unknown layer', function () {
    $this->renderer->renderLayer('nonexistent_layer');
})->throws(LayerNotFoundException::class);

it('sets projection', function () {
    $projection = new Projection('EPSG:3857');
    $result = $this->renderer->setProjection($projection);

    expect($result)->toBeInstanceOf(MapRenderer::class);
});

it('sets output format', function () {
    $result = $this->renderer->setOutputFormat(OutputFormatType::PNG);

    expect($result)->toBeInstanceOf(MapRenderer::class);
});
