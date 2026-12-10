<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Http\Controllers\MapServerController;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;

it('provides the welcome view data with derived endpoints', function () {
    config()->set('mapserver.ogc.prefix', 'gis');
    config()->set('mapserver.default', 'main');
    config()->set('mapserver.maps', [
        'main' => ['mapfile' => '/a.map'],
        'alt' => ['mapfile' => '/b.map'],
    ]);
    config()->set('mapserver.debug', true);

    $view = (new MapServerController)->welcome(new MapScriptExtension);
    $data = $view->getData();

    expect($data['packageName'])->toBe('offline-agency/laravel-mapserver')
        ->and($data['prefix'])->toBe('gis')
        ->and($data['defaultConnection'])->toBe('main')
        ->and($data['maps'])->toBe(['main', 'alt'])
        ->and($data['debug'])->toBeTrue()
        ->and($data['mapscriptLoaded'])->toBe(extension_loaded('mapscript'))
        ->and($data['phpVersion'])->toBe(PHP_VERSION)
        ->and($data['endpoints'])->toHaveCount(4)
        ->and($data['endpoints'][0]['uri'])->toBe('/gis/wms')
        ->and($data['endpoints'][1]['uri'])->toBe('/gis/wfs')
        ->and($data['endpoints'][2]['uri'])->toBe('/gis/map')
        ->and($data['endpoints'][3]['uri'])->toBe('/gis/legend');
});

it('falls back to defaults when config is missing', function () {
    config()->set('mapserver.ogc.prefix', null);
    config()->set('mapserver.default', null);
    config()->set('mapserver.maps', []);

    $data = (new MapServerController)->welcome(new MapScriptExtension)->getData();

    expect($data['prefix'])->toBe('mapserver')
        ->and($data['defaultConnection'])->toBe('main')
        ->and($data['maps'])->toBe([])
        ->and($data['endpoints'][0]['uri'])->toBe('/mapserver/wms');
});

it('exposes each endpoint with a name, method, uri and description', function () {
    $endpoints = (new MapServerController)->welcome(new MapScriptExtension)->getData()['endpoints'];

    foreach ($endpoints as $endpoint) {
        expect($endpoint)->toHaveKeys(['name', 'method', 'uri', 'description'])
            ->and((string) $endpoint['name'])->not->toBe('')
            ->and((string) $endpoint['method'])->not->toBe('')
            ->and((string) $endpoint['uri'])->not->toBe('')
            ->and((string) $endpoint['description'])->not->toBe('');
    }
});

it('lists WMS and WFS as GET/POST endpoints', function () {
    $endpoints = collect((new MapServerController)->welcome(new MapScriptExtension)->getData()['endpoints']);

    expect($endpoints->firstWhere('name', 'WMS')['method'])->toBe('GET / POST')
        ->and($endpoints->firstWhere('name', 'WFS')['method'])->toBe('GET / POST');
});

it('lists map and legend as GET-only endpoints', function () {
    $endpoints = collect((new MapServerController)->welcome(new MapScriptExtension)->getData()['endpoints']);

    expect($endpoints->firstWhere('name', 'Map')['method'])->toBe('GET')
        ->and($endpoints->firstWhere('name', 'Legend')['method'])->toBe('GET');
});

it('coerces a non-boolean debug config to a boolean', function () {
    config()->set('mapserver.debug', 1);

    $data = (new MapServerController)->welcome(new MapScriptExtension)->getData();

    expect($data['debug'])->toBeBool()
        ->and($data['debug'])->toBeTrue();
});

it('exposes the package description as a non-empty string', function () {
    $data = (new MapServerController)->welcome(new MapScriptExtension)->getData();

    expect((string) $data['packageDescription'])
        ->not->toBe('')
        ->toContain('MapServer');
});

it('every endpoint URI begins with a leading slash', function () {
    $endpoints = (new MapServerController)->welcome(new MapScriptExtension)->getData()['endpoints'];

    foreach ($endpoints as $endpoint) {
        expect((string) $endpoint['uri'])->toStartWith('/');
    }
});

it('every endpoint name is in the expected set', function () {
    $endpoints = (new MapServerController)->welcome(new MapScriptExtension)->getData()['endpoints'];
    $names = array_map(fn ($e) => (string) $e['name'], $endpoints);

    sort($names);
    expect($names)->toBe(['Legend', 'Map', 'WFS', 'WMS']);
});

it('endpoints count is exactly 4', function () {
    expect((new MapServerController)->welcome(new MapScriptExtension)->getData()['endpoints'])->toHaveCount(4);
});

it('mapscriptLoaded flag matches the runtime', function () {
    expect((new MapServerController)->welcome(new MapScriptExtension)->getData()['mapscriptLoaded'])
        ->toBe(extension_loaded('mapscript'));
});

it('phpVersion reflects PHP_VERSION constant', function () {
    expect((new MapServerController)->welcome(new MapScriptExtension)->getData()['phpVersion'])
        ->toBe(PHP_VERSION);
});

it('maps key is a list of strings only', function () {
    config()->set('mapserver.maps', [
        'a' => ['mapfile' => '/x'],
        'b' => ['mapfile' => '/y'],
    ]);

    $maps = (new MapServerController)->welcome(new MapScriptExtension)->getData()['maps'];

    expect($maps)->toBeArray();
    foreach ($maps as $name) {
        expect($name)->toBeString();
    }
});
