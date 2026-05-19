<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\WmtsUrlBuilder;

it('builds a RESTful tile URL template by default', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts')
        ->layer('my_layer')
        ->getTileTemplate();

    expect($url)->toBe('https://tile.example.com/wmts/my_layer/default/EPSG:3857/{z}/{x}/{y}.png');
});

it('builds a KVP tile URL when restful is false', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts')
        ->layer('my_layer')
        ->getTileTemplate(restful: false);

    expect($url)
        ->toContain('SERVICE=WMTS')
        ->toContain('VERSION=1.0.0')
        ->toContain('REQUEST=GetTile')
        ->toContain('LAYER=my_layer')
        ->toContain('TILEMATRIX=%7Bz%7D')
        ->toContain('TILEROW=%7By%7D')
        ->toContain('TILECOL=%7Bx%7D')
        ->toContain('FORMAT=image%2Fpng');
});

it('applies a custom style', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts')
        ->layer('my_layer')
        ->style('raster')
        ->getTileTemplate();

    expect($url)->toContain('/raster/');
});

it('applies a custom tile matrix set', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts')
        ->layer('my_layer')
        ->tileMatrixSet('EPSG:4326')
        ->getTileTemplate();

    expect($url)->toContain('/EPSG:4326/');
});

it('strips trailing slash from base URL', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts/')
        ->layer('my_layer')
        ->getTileTemplate();

    expect($url)->not->toContain('wmts//');
    expect($url)->toStartWith('https://tile.example.com/wmts/my_layer');
});

it('is immutable — original builder is unaffected', function () {
    $base = WmtsUrlBuilder::make('https://tile.example.com/wmts')->layer('base');
    $modified = $base->style('custom');

    expect($base->getTileTemplate())->toContain('/default/');
    expect($modified->getTileTemplate())->toContain('/custom/');
});

it('preserves explicit RESTful style and matrix overrides in the URL path', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts')
        ->layer('roads')
        ->style('night')
        ->tileMatrixSet('GoogleMapsCompatible')
        ->getTileTemplate();

    expect($url)->toBe(
        'https://tile.example.com/wmts/roads/night/GoogleMapsCompatible/{z}/{x}/{y}.png',
    );
});

it('KVP mode embeds the same style and matrix overrides', function () {
    $url = WmtsUrlBuilder::make('https://tile.example.com/wmts')
        ->layer('roads')
        ->style('night')
        ->tileMatrixSet('GoogleMapsCompatible')
        ->getTileTemplate(restful: false);

    expect($url)
        ->toContain('LAYER=roads')
        ->toContain('STYLE=night')
        ->toContain('TILEMATRIXSET=GoogleMapsCompatible');
});

it('layer mutation does not affect the previous instance', function () {
    $first = WmtsUrlBuilder::make('https://tile.example.com/wmts')->layer('a');
    $second = $first->layer('b');

    expect($first->getTileTemplate())->toContain('/a/')
        ->and($second->getTileTemplate())->toContain('/b/')
        ->and($first)->not->toBe($second);
});

it('tileMatrixSet mutation does not affect the previous instance', function () {
    $first = WmtsUrlBuilder::make('https://tile.example.com/wmts')->layer('x');
    $second = $first->tileMatrixSet('EPSG:4326');

    expect($first->getTileTemplate())->toContain('/EPSG:3857/')
        ->and($second->getTileTemplate())->toContain('/EPSG:4326/');
});
