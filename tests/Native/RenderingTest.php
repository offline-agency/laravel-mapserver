<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileInvalidException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;

beforeEach(function () {
    config(['mapserver.maps.main.mapfile' => realpath(__DIR__.'/../Fixtures/render.map')]);
});

it('renders the local fixture natively as a 64x48 PNG with the expected pixels', function () {
    $image = mapserver()->renderer()->render();
    $png = Png::decode($image->bytes);

    expect($image->mimeType)->toBe('image/png')
        ->and($image->format)->toBe(OutputFormatType::PNG)
        ->and([$image->width, $image->height])->toBe([64, 48])
        ->and(getimagesizefromstring($image->bytes))->toMatchArray([0 => 64, 1 => 48, 'mime' => 'image/png'])
        ->and([$png->width, $png->height])->toBe([64, 48])
        // left half: the red polygon; right half: the white IMAGECOLOR
        ->and($png->rgb(8, 24))->toBe([255, 0, 0])
        ->and($png->rgb(24, 8))->toBe([255, 0, 0])
        ->and($png->rgb(40, 40))->toBe([255, 255, 255])
        ->and($png->rgb(56, 24))->toBe([255, 255, 255]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('honours a requested size and extent when rendering natively', function () {
    // Only the right (white) half of the map, at twice the resolution.
    $image = mapserver()->renderer()->render(
        new BoundingBox(40.0, 0.0, 64.0, 48.0),
        32,
        64,
    );
    $png = Png::decode($image->bytes);

    expect([$png->width, $png->height])->toBe([32, 64])
        ->and($png->rgb(16, 32))->toBe([255, 255, 255]);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('renders a single layer natively and restores the layer statuses', function () {
    $renderer = mapserver()->renderer();
    $image = $renderer->renderLayer('left_half');

    expect(Png::decode($image->bytes)->rgb(8, 24))->toBe([255, 0, 0])
        ->and(mapserver()->layers()->findOrFail('left_half')->status->value)->toBe('on');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('reports a missing mapfile with a domain exception', function () {
    (new MapFileLoader)->load(sys_get_temp_dir().'/does-not-exist-'.bin2hex(random_bytes(4)).'.map');
})->throws(MapFileNotFoundException::class)
    ->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('reports an unparsable mapfile with a domain exception', function () {
    $file = sys_get_temp_dir().'/broken-'.getmypid().'-'.bin2hex(random_bytes(4)).'.map';
    file_put_contents($file, "MAP\n  NAME \"broken\"\n  LAYER\n");

    try {
        (new MapFileLoader)->load($file);
    } finally {
        unlink($file);
    }
})->throws(MapFileInvalidException::class)
    ->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
