<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\WmsUrlBuilder;
use OfflineAgency\LaravelMapserver\WmtsUrlBuilder;

describe('WmsUrlBuilder', function () {
    it('appends GetMap parameters to a masked URL without touching its encoded query', function () {
        $url = WmsUrlBuilder::make('https://maps.example.test/wms?_t=abc%2Fdef&map=%2Fdata%2Fa.map')
            ->layers(['roads', 'rivers'])
            ->styles(['s1', 's2'])
            ->getMap();

        expect($url)->toBe(
            'https://maps.example.test/wms?_t=abc%2Fdef&map=%2Fdata%2Fa.map'
            .'&SERVICE=WMS&VERSION=1.3.0&REQUEST=GetMap&CRS=EPSG%3A4326&LAYERS=roads%2Crivers'
            .'&FORMAT=image%2Fpng&TRANSPARENT=TRUE&BBOX=%7Bbbox-epsg-4326%7D&WIDTH=512&HEIGHT=512&STYLES=s1%2Cs2'
        );
    });

    it('appends GetLegendGraphic parameters to a masked URL with a single ?', function () {
        expect(WmsUrlBuilder::make('https://maps.example.test/wms?_t=abc%2Fdef')->getLegendGraphic('roads'))->toBe(
            'https://maps.example.test/wms?_t=abc%2Fdef&SERVICE=WMS&VERSION=1.3.0&REQUEST=GetLegendGraphic&LAYER=roads&FORMAT=image%2Fpng'
        );
    });

    it('encodes raw parameter values exactly once', function () {
        $url = WmsUrlBuilder::make('https://x.test/wms')
            ->layers(['a'])
            ->filter("name = 'a b' AND id IN (1,2)")
            ->sld('<x/>')
            ->gutter(2)
            ->buffer(3)
            ->size(256, 128)
            ->versionFromLegacyId(1)
            ->srid(3857)
            ->getMap();

        expect($url)->toBe(
            'https://x.test/wms?SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&SRS=EPSG%3A3857&LAYERS=a'
            .'&FORMAT=image%2Fpng&TRANSPARENT=TRUE&BBOX=%7Bbbox-epsg-3857%7D&WIDTH=256&HEIGHT=128'
            .'&CQL_FILTER=name+%3D+%27a+b%27+AND+id+IN+%281%2C2%29&SLD_BODY=%3Cx%2F%3E&MAP_GUTTER=2&BUFFER=3'
        )->and(urldecode((string) parse_url($url, PHP_URL_QUERY)))->toContain("CQL_FILTER=name = 'a b' AND id IN (1,2)");
    });

    it('falls back to WMS 1.3.0 and PNG for unknown legacy ids', function () {
        expect(WmsUrlBuilder::make('https://x.test/wms')->versionFromLegacyId(99)->formatFromLegacyId(99)->getMap())->toBe(
            'https://x.test/wms?SERVICE=WMS&VERSION=1.3.0&REQUEST=GetMap&CRS=EPSG%3A4326&LAYERS='
            .'&FORMAT=image%2Fpng&TRANSPARENT=TRUE&BBOX=%7Bbbox-epsg-4326%7D&WIDTH=512&HEIGHT=512'
        );
    });

    it('omits STYLES when no style is configured', function () {
        expect(WmsUrlBuilder::make('https://x.test/wms')->layers(['a'])->getMap())->not->toContain('STYLES=');
    });
});

describe('WmtsUrlBuilder', function () {
    it('keeps already-encoded path segments and normalises trailing slashes', function () {
        expect(WmtsUrlBuilder::make('https://t.test/a%20b/wmts///')->layer('o')->style('s')->tileMatrixSet('EPSG:4326')->getTileTemplate())
            ->toBe('https://t.test/a%20b/wmts/o/s/EPSG:4326/{z}/{x}/{y}.png');
    });

    it('builds the KVP template Author uses (restful: false) on a plain base URL', function () {
        expect(WmtsUrlBuilder::make('https://t.test/wmts')->layer('o')->getTileTemplate(restful: false))->toBe(
            'https://t.test/wmts?SERVICE=WMTS&VERSION=1.0.0&REQUEST=GetTile&LAYER=o&STYLE=default'
            .'&TILEMATRIXSET=EPSG%3A3857&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}&FORMAT=image%2Fpng'
        );
    });

    it('appends the KVP template to a masked base URL with & and keeps the token as is', function () {
        expect(WmtsUrlBuilder::make('https://t.test/wmts?_t=abc%2Fdef')->layer('o')->getTileTemplate(restful: false))->toBe(
            'https://t.test/wmts?_t=abc%2Fdef&SERVICE=WMTS&VERSION=1.0.0&REQUEST=GetTile&LAYER=o&STYLE=default'
            .'&TILEMATRIXSET=EPSG%3A3857&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}&FORMAT=image%2Fpng'
        );
    });

    it('keeps a token that ends with a slash intact', function () {
        expect(WmtsUrlBuilder::make('https://t.test/wmts/?_t=abc/')->layer('o')->getTileTemplate(restful: false))
            ->toStartWith('https://t.test/wmts?_t=abc/&SERVICE=WMTS&')
            ->and(WmtsUrlBuilder::make('https://t.test/wmts/?_t=abc/')->layer('o')->getTileTemplate())
            ->toBe('https://t.test/wmts/o/default/EPSG:3857/{z}/{x}/{y}.png?_t=abc/');
    });

    it('puts the RESTful path before the query string of a masked base URL', function () {
        expect(WmtsUrlBuilder::make('https://t.test/wmts/?_t=abc%2Fdef')->layer('o')->getTileTemplate())
            ->toBe('https://t.test/wmts/o/default/EPSG:3857/{z}/{x}/{y}.png?_t=abc%2Fdef');
    });
});
