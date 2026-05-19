<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use OfflineAgency\LaravelMapserver\Console\InstallCommand;

beforeEach(function () {
    $this->tempDir = sys_get_temp_dir().'/mapserver-install-test-'.uniqid();
    config()->set('mapserver.paths.temp', $this->tempDir);
});

afterEach(function () {
    if (is_string($this->tempDir) && File::isDirectory($this->tempDir)) {
        File::deleteDirectory($this->tempDir);
    }
});

it('runs the install command successfully', function () {
    $this->artisan('mapserver:install')->assertSuccessful();
});

it('creates the temp directory if missing', function () {
    expect(File::isDirectory($this->tempDir))->toBeFalse();

    $this->artisan('mapserver:install');

    expect(File::isDirectory($this->tempDir))->toBeTrue();
});

it('leaves an existing temp directory untouched', function () {
    File::makeDirectory($this->tempDir, 0o755, true);
    File::put($this->tempDir.'/keep-me.txt', 'preserved');

    $this->artisan('mapserver:install')->assertSuccessful();

    expect(File::exists($this->tempDir.'/keep-me.txt'))->toBeTrue();
});

it('accepts the --force flag without erroring', function () {
    $this->artisan('mapserver:install', ['--force' => true])->assertSuccessful();
});

it('still succeeds when no temp path is configured', function () {
    config()->set('mapserver.paths.temp', null);

    $this->artisan('mapserver:install')->assertSuccessful();
});

it('exposes the documented signature and description', function () {
    $command = new InstallCommand;

    $reflection = new ReflectionClass($command);
    $signature = $reflection->getProperty('signature')->getValue($command);
    $description = $reflection->getProperty('description')->getValue($command);

    expect($signature)
        ->toContain('mapserver:install')
        ->toContain('{--force');
    expect((string) $description)->toContain('Install');
});

it('handle() returns Command::SUCCESS on the happy path', function () {
    $exit = $this->artisan('mapserver:install')->run();

    expect($exit)->toBe(0);
});
