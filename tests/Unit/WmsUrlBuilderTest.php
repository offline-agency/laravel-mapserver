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
