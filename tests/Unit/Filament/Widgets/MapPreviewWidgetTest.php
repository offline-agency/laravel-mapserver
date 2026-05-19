<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\Widgets\MapPreviewWidget;

it('reports the default connection and its mapfile', function () {
    config()->set('mapserver.default', 'main');
    config()->set('mapserver.maps.main.mapfile', '/tmp/demo.map');

    $preview = (new MapPreviewWidget)->getPreview();

    expect($preview['connection'])->toBe('main')
        ->and($preview['mapfile'])->toBe('/tmp/demo.map')
        ->and($preview['extension'])->toBe(extension_loaded('mapscript'));
});

it('returns a null mapfile when none is configured', function () {
    config()->set('mapserver.default', 'main');
    config()->set('mapserver.maps.main', []);

    $preview = (new MapPreviewWidget)->getPreview();

    expect($preview['connection'])->toBe('main')
        ->and($preview['mapfile'])->toBeNull();
});

it('returns a null mapfile when the config value is not a string', function () {
    config()->set('mapserver.default', 'main');
    config()->set('mapserver.maps.main.mapfile', ['nested']);

    $preview = (new MapPreviewWidget)->getPreview();

    expect($preview['mapfile'])->toBeNull();
});

it('always reports the extension flag as a boolean', function () {
    $preview = (new MapPreviewWidget)->getPreview();

    expect($preview['extension'])->toBeBool();
});

it('reflects a non-default connection name when overridden in config', function () {
    config()->set('mapserver.default', 'cadastre');
    config()->set('mapserver.maps.cadastre.mapfile', '/m/c.map');

    $preview = (new MapPreviewWidget)->getPreview();

    expect($preview['connection'])->toBe('cadastre')
        ->and($preview['mapfile'])->toBe('/m/c.map');
});

it('returns the documented array shape', function () {
    $preview = (new MapPreviewWidget)->getPreview();

    expect(array_keys($preview))->toBe(['connection', 'mapfile', 'extension']);
});

it('connection key is always a string', function () {
    expect((new MapPreviewWidget)->getPreview()['connection'])->toBeString();
});
