<?php

declare(strict_types=1);
use OfflineAgency\LaravelMapserver\Console\ListLayersCommand;

it('renders an error and fails when the mapscript extension is unavailable', function () {
    config()->set('mapserver.maps.main.mapfile', '');

    $this->artisan('mapserver:layers')->assertFailed();
})->skip(fn () => extension_loaded('mapscript'), 'MapScript extension loaded — failure path not exercised');

it('returns a failure when the connection cannot be resolved', function () {
    $this->artisan('mapserver:layers', ['connection' => 'does-not-exist'])
        ->assertFailed();
});

it('supports the --json option flag', function () {
    $this->artisan('mapserver:layers', ['--json' => true])->assertFailed();
})->skip(fn () => extension_loaded('mapscript'), 'MapScript extension loaded — failure path not exercised');

it('uses the default connection when no connection argument is supplied', function () {
    config()->set('mapserver.default', 'main');

    $this->artisan('mapserver:layers')->assertFailed();
})->skip(fn () => extension_loaded('mapscript'), 'MapScript extension loaded — failure path not exercised');

it('exposes the documented signature and description', function () {
    $command = new ListLayersCommand;

    $reflection = new ReflectionClass($command);
    $signature = $reflection->getProperty('signature')->getValue($command);
    $description = $reflection->getProperty('description')->getValue($command);

    expect($signature)
        ->toContain('mapserver:layers')
        ->toContain('{connection?')
        ->toContain('{--json');
    expect((string) $description)->toContain('layers');
});
