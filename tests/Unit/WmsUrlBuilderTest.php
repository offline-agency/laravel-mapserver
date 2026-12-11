<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\WmsUrlBuilder;

it('builds a basic WMS GetMap URL with defaults', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->getMap();

    expect($url)
        ->toContain('SERVICE=WMS')
        ->toContain('VERSION=1.3.0')
        ->toContain('REQUEST=GetMap')
        ->toContain('CRS=EPSG%3A4326')
        ->toContain('LAYERS=layer1')
        ->toContain('FORMAT=image%2Fpng')
        ->toContain('TRANSPARENT=TRUE')
        ->toContain('BBOX=%7Bbbox-epsg-4326%7D');
});

it('uses SRS instead of CRS for WMS 1.1.1', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->versionFromLegacyId(1)
        ->layers(['layer1'])
        ->getMap();

    expect($url)
        ->toContain('VERSION=1.1.1')
        ->toContain('SRS=EPSG%3A4326')
        ->not->toContain('CRS=');
});

it('applies a custom SRID', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->srid(3857)
        ->getMap();

    expect($url)
        ->toContain('CRS=EPSG%3A3857')
        ->toContain('BBOX=%7Bbbox-epsg-3857%7D');
});

it('joins multiple layers with comma', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['alpha', 'beta', 'gamma'])
        ->getMap();

    expect($url)->toContain('LAYERS=alpha%2Cbeta%2Cgamma');
});

it('applies optional CQL_FILTER', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->filter("type='park'")
        ->getMap();

    expect($url)->toContain('CQL_FILTER=');
});

it('applies optional SLD_BODY', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->sld('<StyledLayerDescriptor />')
        ->getMap();

    expect($url)->toContain('SLD_BODY=');
});

it('applies gutter and buffer when set', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->gutter(10)
        ->buffer(5)
        ->getMap();

    expect($url)
        ->toContain('MAP_GUTTER=10')
        ->toContain('BUFFER=5');
});

it('applies custom image size', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->size(256, 256)
        ->getMap();

    expect($url)
        ->toContain('WIDTH=256')
        ->toContain('HEIGHT=256');
});

it('defaults to 512x512 when size is not set', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->getMap();

    expect($url)
        ->toContain('WIDTH=512')
        ->toContain('HEIGHT=512');
});

it('resolves JPEG format from legacy ID', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->formatFromLegacyId(3)
        ->getMap();

    expect($url)->toContain('FORMAT=image%2Fjpeg');
});

it('is immutable — original builder is unaffected', function () {
    $base = WmsUrlBuilder::make('https://map.example.com/wms')->layers(['base']);
    $modified = $base->srid(3857);

    expect($base->getMap())->toContain('CRS=EPSG%3A4326');
    expect($modified->getMap())->toContain('CRS=EPSG%3A3857');
});

it('builds a GetLegendGraphic URL', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->getLegendGraphic('my_layer');

    expect($url)
        ->toContain('SERVICE=WMS')
        ->toContain('REQUEST=GetLegendGraphic')
        ->toContain('LAYER=my_layer')
        ->toContain('FORMAT=image%2Fpng');
});

it('GetLegendGraphic respects configured version', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->versionFromLegacyId(1)
        ->getLegendGraphic('my_layer');

    expect($url)->toContain('VERSION=1.1.1');
});

it('renders TRANSPARENT=FALSE when transparency is disabled', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->transparent(false)
        ->getMap();

    expect($url)->toContain('TRANSPARENT=FALSE')
        ->not->toContain('TRANSPARENT=TRUE');
});

it('produces an empty LAYERS= parameter when no layers are set', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')->getMap();

    expect($url)->toMatch('/LAYERS=(&|$)/');
});

it('legacy format ID 4 ("PNG 8 bit") resolves to PNG8', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->formatFromLegacyId(4)
        ->getMap();

    expect($url)->toContain('FORMAT=image%2Fpng8');
});

it('legacy version ID 3 (1.1.1) builds a 1.1.1 request with SRS', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->srid(3857)
        ->versionFromLegacyId(3)
        ->getMap();

    expect($url)->toContain('VERSION=1.1.1')
        ->toContain('SRS=EPSG%3A3857')
        ->not->toContain('CRS=');
});

it('legacy format ID 2 resolves to PNG8', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['layer1'])
        ->formatFromLegacyId(2)
        ->getMap();

    expect($url)->toContain('FORMAT=image%2Fpng8');
});

it('unknown legacy version IDs fall back to 1.3.0', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->versionFromLegacyId(99)
        ->layers(['layer1'])
        ->getMap();

    expect($url)->toContain('VERSION=1.3.0');
});

it('unknown legacy format IDs fall back to PNG', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['x'])
        ->formatFromLegacyId(99)
        ->getMap();

    expect($url)->toContain('FORMAT=image%2Fpng');
});

it('GetLegendGraphic carries the LAYER and FORMAT parameters', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->formatFromLegacyId(3)
        ->getLegendGraphic('roads');

    expect($url)
        ->toContain('REQUEST=GetLegendGraphic')
        ->toContain('LAYER=roads')
        ->toContain('FORMAT=image%2Fjpeg');
});

it('immutable chain preserves base when changing layers', function () {
    $base = WmsUrlBuilder::make('https://map.example.com/wms')->layers(['a']);
    $modified = $base->layers(['b', 'c']);

    expect($base->getMap())->toContain('LAYERS=a')
        ->not->toContain('LAYERS=b%2Cc');
    expect($modified->getMap())->toContain('LAYERS=b%2Cc');
});

it('immutable chain preserves base when changing size', function () {
    $base = WmsUrlBuilder::make('https://map.example.com/wms')->layers(['x'])->size(256, 256);
    $modified = $base->size(1024, 768);

    expect($base->getMap())->toContain('WIDTH=256')->toContain('HEIGHT=256');
    expect($modified->getMap())->toContain('WIDTH=1024')->toContain('HEIGHT=768');
});

it('includes both SLD_BODY and CQL_FILTER when set together', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms')
        ->layers(['x'])
        ->filter("name = 'foo'")
        ->sld('<StyledLayerDescriptor/>')
        ->getMap();

    expect($url)
        ->toContain('CQL_FILTER=')
        ->toContain('SLD_BODY=');
});

it('appends with & instead of ? when the base URL already carries a query string', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms?_t=abc123')
        ->layers(['x'])
        ->getMap();

    expect($url)
        ->toStartWith('https://map.example.com/wms?_t=abc123&')
        ->and(substr_count($url, '?'))->toBe(1);
});

it('GetLegendGraphic also appends with & when the base URL already carries a query string', function () {
    $url = WmsUrlBuilder::make('https://map.example.com/wms?_t=abc123')
        ->getLegendGraphic('layer1');

    expect($url)
        ->toStartWith('https://map.example.com/wms?_t=abc123&')
        ->and(substr_count($url, '?'))->toBe(1);
});
