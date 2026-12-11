<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Services\MapFileLoader;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/mapserver-loader-config-'.getmypid().'-'.bin2hex(random_bytes(6));
    mkdir($this->dir);
    $this->env = ['PROJ_LIB' => getenv('PROJ_LIB'), 'MS_ERRORFILE' => getenv('MS_ERRORFILE')];
    $this->fixture = (string) realpath(__DIR__.'/../Fixtures/render.map');
});

afterEach(function () {
    foreach ($this->env as $name => $value) {
        putenv($value === false ? $name : "{$name}={$value}");
    }
    foreach ((array) glob($this->dir.'/*') as $file) {
        @unlink((string) $file);
    }
    @rmdir($this->dir);
});

it('ignores the configuration while no map is loaded', function () {
    $loader = new MapFileLoader;

    expect($loader->applyConfig(['debug' => true, 'proj_path' => $this->dir]))->toBe($loader)
        ->and($loader->isLoaded())->toBeFalse()
        ->and(getenv('MS_ERRORFILE'))->toBe($this->env['MS_ERRORFILE']);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('applies an existing font set and symbol set to the map', function () {
    file_put_contents($this->dir.'/fonts.list', '');
    file_put_contents($this->dir.'/symbols.sym', "SYMBOLSET\nEND\n");

    $loader = (new MapFileLoader)->load($this->fixture)->applyConfig([
        'font_set' => $this->dir.'/fonts.list',
        'symbol_set' => $this->dir.'/symbols.sym',
    ]);

    expect($loader->getMapObj()->fontset->filename)->toBe($this->dir.'/fonts.list')
        ->and($loader->getMapObj()->symbolset->filename)->toBe($this->dir.'/symbols.sym');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('skips font and symbol sets that do not exist', function () {
    $loader = (new MapFileLoader)->load($this->fixture);
    $before = [$loader->getMapObj()->fontset->filename, $loader->getMapObj()->symbolset->filename];

    $loader->applyConfig(['font_set' => $this->dir.'/missing.list', 'symbol_set' => $this->dir.'/missing.sym']);

    expect([$loader->getMapObj()->fontset->filename, $loader->getMapObj()->symbolset->filename])->toBe($before);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('exports PROJ_LIB for an existing projections directory', function () {
    (new MapFileLoader)->load($this->fixture)->applyConfig(['proj_path' => $this->dir]);

    expect(getenv('PROJ_LIB'))->toBe($this->dir);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('enables MapServer debugging with an error file in the temp path', function () {
    $loader = (new MapFileLoader)->load($this->fixture)->applyConfig(['debug' => true, 'temp_path' => $this->dir]);

    expect($loader->getMapObj()->debug)->toBe(5)
        ->and(getenv('MS_ERRORFILE'))->toBe($this->dir.'/mapserver_errors.log');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('falls back to the system temp directory for the error file', function () {
    (new MapFileLoader)->load($this->fixture)->applyConfig(['debug' => true]);

    expect(getenv('MS_ERRORFILE'))->toBe(sys_get_temp_dir().'/mapserver_errors.log');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
