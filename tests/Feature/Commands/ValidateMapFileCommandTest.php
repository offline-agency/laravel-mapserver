<?php

declare(strict_types=1);
use OfflineAgency\LaravelMapserver\Console\ValidateMapFileCommand;

it('fails gracefully when no mapfile is configured', function () {
    config()->set('mapserver.maps.main.mapfile', '');

    $this->artisan('mapserver:validate')->assertFailed();
});

it('fails when the connection does not exist', function () {
    $this->artisan('mapserver:validate', ['connection' => 'missing'])
        ->assertFailed();
});

it('exposes the documented signature and description', function () {
    $command = new ValidateMapFileCommand;

    $reflection = new ReflectionClass($command);
    $signature = $reflection->getProperty('signature')->getValue($command);
    $description = $reflection->getProperty('description')->getValue($command);

    expect($signature)
        ->toContain('mapserver:validate')
        ->toContain('{connection?');
    expect((string) $description)->toContain('Validate');
});

it('also fails when invoked with an explicit "main" connection and no mapfile', function () {
    config()->set('mapserver.maps.main.mapfile', '');

    $this->artisan('mapserver:validate', ['connection' => 'main'])->assertFailed();
});
