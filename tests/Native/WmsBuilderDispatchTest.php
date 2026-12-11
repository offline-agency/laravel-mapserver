<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\WmsGetMapTileCache;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;
use OfflineAgency\LaravelMapserver\WmsUrlBuilder;

/*
 * Sends the GetMap URLs WmsUrlBuilder produces for Author's legacy format and
 * version IDs to MapServer, through WmsHandler, instead of only comparing
 * strings. STYLES= is appended as Author's WMS proxy does: the builder omits
 * it when no style is set (unchanged since v0.0.7).
 */

function dispatchBuilderUrl(string $mapfile, string $url): Response
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $loader = (new MapFileLoader)->load((string) realpath($mapfile));

    return (new WmsHandler($loader, new OgcRequestFactory, new WmsGetMapTileCache($loader, false, 60)))
        ->handleRequest(Request::create('/wms', 'GET', $query + ['STYLES' => '']));
}

function authorGetMapUrl(int $versionId, int $formatId): string
{
    return WmsUrlBuilder::make('https://author.test/wms')
        ->layers(['countries'])
        ->srid(4326)
        ->size(64, 64)
        ->versionFromLegacyId($versionId)
        ->formatFromLegacyId($formatId)
        ->getMap()
        |> (fn (string $url): string => str_replace('%7Bbbox-epsg-4326%7D', '-90,-180,90,180', $url))
        |> (fn (string $url): string => str_replace('BBOX=-90,-180,90,180', 'BBOX='.($versionId === 4 ? '-90,-180,90,180' : '-180,-90,180,90'), $url));
}

it('renders every Author legacy format ID against a mapfile with Author\'s output formats', function (int $formatId, string $contentType) {
    $response = dispatchBuilderUrl(__DIR__.'/../Fixtures/wms-author-formats.map', authorGetMapUrl(4, $formatId));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBe($contentType);

    $body = (string) $response->getContent();

    if ($contentType === 'image/jpeg') {
        expect(substr($body, 0, 3))->toBe("\xFF\xD8\xFF");

        return;
    }

    // IHDR: width, height, bit depth, colour type (3 = palette, 2/6 = RGB/RGBA).
    $ihdr = unpack('Nwidth/Nheight/Cdepth/Ccolour', substr($body, 16, 10));
    expect(substr($body, 0, 8))->toBe("\x89PNG\r\n\x1a\n")
        ->and([$ihdr['width'], $ihdr['height']])->toBe([64, 64])
        ->and($ihdr['colour'])->toBe($contentType === 'image/png8' ? 3 : 6);
})->with([
    'AGG PNG 24 bit (1)' => [1, 'image/png'],
    'AGG PNG PC256 (2)' => [2, 'image/png8'],
    'AGG JPG (3)' => [3, 'image/jpeg'],
    'PNG 8 bit (4)' => [4, 'image/png8'],
    'PNG 24 bit (5)' => [5, 'image/png'],
    'PNG 32 bit Trasp (6)' => [6, 'image/png'],
    'AGG Q (7)' => [7, 'image/png8'],
    'AGG PNG quantized (9)' => [9, 'image/png8'],
])->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('renders Author legacy version IDs 1-3 as WMS 1.1.1 with SRS and 4 as 1.3.0 with CRS', function (int $versionId) {
    $url = authorGetMapUrl($versionId, 1);
    $response = dispatchBuilderUrl(__DIR__.'/../Fixtures/wms-author-formats.map', $url);

    expect($url)->toContain($versionId === 4 ? 'VERSION=1.3.0&' : 'VERSION=1.1.1&')
        ->toContain($versionId === 4 ? '&CRS=' : '&SRS=')
        ->and($response->getStatusCode())->toBe(200)
        ->and(Png::decode((string) $response->getContent())->width)->toBe(64);
})->with([1, 2, 3, 4])->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('needs an OUTPUTFORMAT with MIMETYPE image/png8 for PNG8: MapServer rejects it otherwise', function () {
    dispatchBuilderUrl(__DIR__.'/../Fixtures/wms.map', authorGetMapUrl(4, 4));
})->throws(RenderException::class, 'Unsupported output format (image/png8)')
    ->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
