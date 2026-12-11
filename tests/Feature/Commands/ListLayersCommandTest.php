<?php

declare(strict_types=1);
use OfflineAgency\LaravelMapserver\Console\ListLayersCommand;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;

it('renders an error and fails when the mapscript extension is unavailable', function () {
    app()->instance(MapScriptExtension::class, new MapScriptExtension(false));

    config()->set('mapserver.maps.main.mapfile', '');

    $this->artisan('mapserver:layers')->assertFailed();
});

it('returns a failure when the connection cannot be resolved', function () {
    $this->artisan('mapserver:layers', ['connection' => 'does-not-exist'])
        ->assertFailed();
});

it('supports the --json option flag', function () {
    app()->instance(MapScriptExtension::class, new MapScriptExtension(false));

    $this->artisan('mapserver:layers', ['--json' => true])->assertFailed();
});

it('uses the default connection when no connection argument is supplied', function () {
    app()->instance(MapScriptExtension::class, new MapScriptExtension(false));

    config()->set('mapserver.default', 'main');

    $this->artisan('mapserver:layers')->assertFailed();
});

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
