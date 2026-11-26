<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WmsGetMapTileCache;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

/*
 * MapServer's WMS dispatch ignores MAP_RESOLUTION, so a print asking for 200 DPI used to get the mapfile's own
 * resolution. WmsHandler now applies it to the map object. MapServer draws a label N points tall as
 * N x RESOLUTION / DEFRESOLUTION pixels, so at the same extent and image size a higher resolution must give a
 * proportionally taller label.
 */
const FONT_FILE = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';

beforeEach(function () {
    if (! extension_loaded('mapscript')) {
        $this->markTestSkipped('MapScript extension not loaded');
    }

    if (! is_file(FONT_FILE)) {
        $this->markTestSkipped('DejaVu Sans Bold is not installed');
    }

    $this->loader = new MapFileLoader;
    $this->loader->load(__DIR__.'/../Fixtures/label-probe.map');
    $this->handler = new WmsHandler($this->loader, new OgcRequestFactory, new WmsGetMapTileCache($this->loader, false, 60));
});

/** @param  array<string, string>  $extra */
function getMap(WmsHandler $handler, array $extra = []): string
{
    $response = $handler->handleRequest(Request::create('/wms', 'GET', array_merge([
        'SERVICE' => 'WMS', 'VERSION' => '1.1.1', 'REQUEST' => 'GetMap', 'LAYERS' => 'probe', 'SRS' => 'EPSG:3857',
        'BBOX' => '0,0,60,20', 'WIDTH' => '600', 'HEIGHT' => '200', 'FORMAT' => 'image/png', 'TRANSPARENT' => 'TRUE', 'STYLES' => '',
    ], $extra)));

    return (string) $response->getContent();
}

/**
 * Height in pixels of the drawn (non-transparent) rows of an 8-bit RGBA PNG. No GD in the test image, so the PNG is
 * read directly: inflate the IDAT chunks, undo the row filters, look at the alpha channel.
 */
function drawnHeight(string $png): int
{
    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $offset = 8;
    $idat = '';
    $width = $height = $colorType = 0;

    while ($offset < strlen($png)) {
        $length = unpack('N', substr($png, $offset, 4))[1];
        $type = substr($png, $offset + 4, 4);
        $data = substr($png, $offset + 8, $length);

        if ($type === 'IHDR') {
            [$width, $height] = array_values(unpack('N2', $data));
            $colorType = ord($data[9]);
        } elseif ($type === 'IDAT') {
            $idat .= $data;
        }

        $offset += 12 + $length;
    }

    expect($colorType)->toBe(6); // RGBA, 8 bits

    $raw = (string) gzuncompress($idat);
    $stride = $width * 4;
    $previous = array_fill(0, $stride, 0);
    $first = null;
    $last = null;

    for ($y = 0; $y < $height; $y++) {
        $filter = ord($raw[$y * ($stride + 1)]);
        $row = array_values(unpack('C*', substr($raw, $y * ($stride + 1) + 1, $stride)));

        for ($i = 0; $i < $stride; $i++) {
            $left = $i >= 4 ? $row[$i - 4] : 0;
            $up = $previous[$i];
            $upLeft = $i >= 4 ? $previous[$i - 4] : 0;
            $row[$i] = ($row[$i] + match ($filter) {
                1 => $left,
                2 => $up,
                3 => intdiv($left + $up, 2),
                4 => (function () use ($left, $up, $upLeft): int {
                    $p = $left + $up - $upLeft;
                    $pa = abs($p - $left);
                    $pb = abs($p - $up);
                    $pc = abs($p - $upLeft);

                    return $pa <= $pb && $pa <= $pc ? $left : ($pb <= $pc ? $up : $upLeft);
                })(),
                default => 0,
            }) & 0xFF;
        }

        for ($i = 3; $i < $stride; $i += 4) {
            if ($row[$i] > 100) {
                $first ??= $y;
                $last = $y;
                break;
            }
        }

        $previous = $row;
    }

    return $first === null ? 0 : $last - $first + 1;
}

it('draws the label proportionally taller when MAP_RESOLUTION is higher', function () {
    $mapfile = drawnHeight(getMap($this->handler));
    $at72 = drawnHeight(getMap($this->handler, ['MAP_RESOLUTION' => '72']));
    $at200 = drawnHeight(getMap($this->handler, ['MAP_RESOLUTION' => '200']));
    $at400 = drawnHeight(getMap($this->handler, ['MAP_RESOLUTION' => '400']));

    expect($mapfile)->toBeGreaterThan(5)
        ->and($at72)->toBe($mapfile)
        ->and($at200 / $at72)->toBeGreaterThan(200 / 72 * 0.85)->toBeLessThan(200 / 72 * 1.15)
        ->and($at400 / $at72)->toBeGreaterThan(400 / 72 * 0.85)->toBeLessThan(400 / 72 * 1.15);
});

it('does not leave the resolution changed for the next request on the shared map', function () {
    $before = drawnHeight(getMap($this->handler));
    getMap($this->handler, ['MAP_RESOLUTION' => '400']);

    expect(drawnHeight(getMap($this->handler)))->toBe($before)
        ->and((float) $this->loader->getMapObj()->resolution)->toBe(72.0);
});

it('ignores a resolution that is not sane, and the other vendor parameters', function (array $extra) {
    expect(drawnHeight(getMap($this->handler, $extra)))->toBe(drawnHeight(getMap($this->handler)));
})->with([
    'too large' => [['MAP_RESOLUTION' => '99999']],
    'not a number' => [['MAP_RESOLUTION' => 'abc']],
    'DPI is not honoured' => [['DPI' => '400']],
    'FORMAT_OPTIONS is not honoured' => [['FORMAT_OPTIONS' => 'dpi:400']],
]);

it('keeps a screen tile and a print tile apart in the GetMap tile cache', function () {
    $cache = new WmsGetMapTileCache($this->loader, true, 60);
    $tile = ['SERVICE' => 'WMS', 'REQUEST' => 'GetMap', 'LAYERS' => 'probe', 'SRS' => 'EPSG:3857', 'BBOX' => '0,0,60,20', 'WIDTH' => '512', 'HEIGHT' => '512', 'FORMAT' => 'image/png'];

    $screen = $cache->buildKey(Request::create('/wms', 'GET', $tile));
    $print = $cache->buildKey(Request::create('/wms', 'GET', $tile + ['MAP_RESOLUTION' => '400']));
    $junk = $cache->buildKey(Request::create('/wms', 'GET', $tile + ['MAP_RESOLUTION' => 'abc']));

    expect($print)->not->toBe($screen)->and($junk)->toBe($screen);
});

it('never reuses a cached image for a request at another resolution', function () {
    // A real GetMap tile cache (512 x 512 tiles) in front of the handler.
    $cache = new WmsGetMapTileCache($this->loader, true, 60);
    $handler = new WmsHandler($this->loader, new OgcRequestFactory, $cache);
    config(['cache.default' => 'array']);
    app('cache')->forgetDriver();
    Cache::flush();

    $tile = ['WIDTH' => '512', 'HEIGHT' => '512'];

    $screen = drawnHeight(getMap($handler, $tile));
    $print = drawnHeight(getMap($handler, $tile + ['MAP_RESOLUTION' => '400']));
    $screenAgain = drawnHeight(getMap($handler, $tile));
    $printAgain = drawnHeight(getMap($handler, $tile + ['MAP_RESOLUTION' => '400']));

    expect($screen)->toBeGreaterThan(5)
        // the print tile was drawn at its own resolution, not served from the screen tile's cache entry
        ->and($print)->toBeGreaterThan($screen * 3)
        // and each is served from its own entry afterwards
        ->and($screenAgain)->toBe($screen)
        ->and($printAgain)->toBe($print);

    // the cache really was in play: the second screen request is a hit
    expect(Cache::has($cache->buildKey(Request::create('/wms', 'GET', ['SERVICE' => 'WMS', 'VERSION' => '1.1.1', 'REQUEST' => 'GetMap', 'LAYERS' => 'probe', 'SRS' => 'EPSG:3857', 'BBOX' => '0,0,60,20', 'FORMAT' => 'image/png', 'TRANSPARENT' => 'TRUE', 'STYLES' => ''] + $tile))))->toBeTrue();
});
