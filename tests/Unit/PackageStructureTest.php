<?php

declare(strict_types=1);

it('ships an OpenAPI spec file', function () {
    $path = __DIR__.'/../../docs/openapi.yaml';

    expect(file_exists($path))->toBeTrue()
        ->and((string) file_get_contents($path))->toContain('openapi: 3.1.0');
});

it('ships a default config file', function () {
    $path = __DIR__.'/../../config/mapserver.php';

    expect(file_exists($path))->toBeTrue();

    $config = require $path;
    expect($config)->toBeArray()
        ->and($config)->toHaveKeys(['default', 'maps', 'ogc', 'openapi', 'api', 'paths', 'debug']);
});

it('ships routes files for each surface', function () {
    foreach (['mapserver.php', 'api.php', 'openapi.php'] as $file) {
        expect(file_exists(__DIR__."/../../routes/{$file}"))->toBeTrue();
    }
});

it('ships a welcome view in the package', function () {
    expect(file_exists(__DIR__.'/../../resources/views/welcome.blade.php'))->toBeTrue();
});

it('exposes a stable composer package name', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect($composer)->toBeArray()
        ->and($composer['name'])->toBe('offline-agency/laravel-mapserver');
});

it('declares the service provider in composer.json extra section', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect($composer['extra']['laravel']['providers'] ?? [])
        ->toContain('OfflineAgency\\LaravelMapserver\\MapServerServiceProvider');
});

it('declares the MapServer facade in composer.json extra section', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect($composer['extra']['laravel']['aliases'] ?? [])
        ->toHaveKey('MapServer');
});

it('routes file references the MapServerController for each endpoint', function () {
    $contents = (string) file_get_contents(__DIR__.'/../../routes/mapserver.php');

    foreach (['welcome', 'wms', 'wfs', 'map', 'legend'] as $method) {
        expect($contents)->toContain("'{$method}'");
    }
});

it('api routes file references each MapApiController action', function () {
    $contents = (string) file_get_contents(__DIR__.'/../../routes/api.php');

    foreach (['index', 'show', 'metadata', 'layers', 'layer', 'updateLayer', 'render', 'renderLayer', 'legend'] as $method) {
        expect($contents)->toContain("'{$method}'");
    }
});

it('openapi routes file references the spec and ui controller actions', function () {
    $contents = (string) file_get_contents(__DIR__.'/../../routes/openapi.php');

    expect($contents)
        ->toContain("'spec'")
        ->toContain("'ui'");
});

it('composer.json autoloads the package namespace', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect($composer['autoload']['psr-4'] ?? [])
        ->toHaveKey('OfflineAgency\\LaravelMapserver\\');
});

it('composer.json autoloads the helpers file', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect($composer['autoload']['files'] ?? [])
        ->toContain('src/helpers.php');
});

it('OpenAPI YAML declares servers and paths sections', function () {
    $yaml = (string) file_get_contents(__DIR__.'/../../docs/openapi.yaml');

    expect($yaml)
        ->toContain('servers:')
        ->toContain('paths:')
        ->toContain('/wms')
        ->toContain('/wfs');
});

it('ships a phpstan.neon config', function () {
    expect(file_exists(__DIR__.'/../../phpstan.neon'))->toBeTrue();
});

it('ships a pint.json config', function () {
    expect(file_exists(__DIR__.'/../../pint.json') || file_exists(__DIR__.'/../../.pint.json'))->toBeTrue();
});

it('ships a phpunit.xml config', function () {
    expect(file_exists(__DIR__.'/../../phpunit.xml')
        || file_exists(__DIR__.'/../../phpunit.xml.dist'))->toBeTrue();
});

it('ships a CHANGELOG.md', function () {
    expect(file_exists(__DIR__.'/../../CHANGELOG.md'))->toBeTrue();
});

it('ships a LICENSE file', function () {
    expect(
        file_exists(__DIR__.'/../../LICENSE')
        || file_exists(__DIR__.'/../../LICENSE.md')
        || file_exists(__DIR__.'/../../LICENSE.txt')
    )->toBeTrue();
});

it('ships a README.md', function () {
    expect(file_exists(__DIR__.'/../../README.md'))->toBeTrue();
});

it('the README references the package name', function () {
    $readme = (string) file_get_contents(__DIR__.'/../../README.md');

    expect($readme)->toContain('laravel-mapserver');
});
