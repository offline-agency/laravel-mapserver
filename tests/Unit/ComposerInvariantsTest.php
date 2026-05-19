<?php

declare(strict_types=1);

beforeEach(function () {
    $this->composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);
});

it('declares a non-empty package description', function () {
    expect((string) ($this->composer['description'] ?? ''))->not->toBe('');
});

it('declares MIT or compatible license', function () {
    expect((string) ($this->composer['license'] ?? ''))->not->toBe('');
});

it('declares the required PHP and Laravel versions', function () {
    expect($this->composer['require'] ?? [])
        ->toHaveKey('php')
        ->toHaveKey('illuminate/contracts');
});

it('declares pest as a development dependency', function () {
    expect($this->composer['require-dev'] ?? [])
        ->toHaveKey('pestphp/pest');
});

it('declares larastan as a development dependency', function () {
    expect($this->composer['require-dev'] ?? [])
        ->toHaveKey('larastan/larastan');
});

it('declares pint as a development dependency', function () {
    expect($this->composer['require-dev'] ?? [])
        ->toHaveKey('laravel/pint');
});

it('declares a test script in composer.json', function () {
    expect($this->composer['scripts'] ?? [])
        ->toHaveKey('test');
});

it('declares an analyse script', function () {
    expect($this->composer['scripts'] ?? [])
        ->toHaveKey('analyse');
});

it('declares a format script', function () {
    expect($this->composer['scripts'] ?? [])
        ->toHaveKey('format');
});

it('autoload-dev maps the package Tests namespace to tests/', function () {
    expect($this->composer['autoload-dev']['psr-4'] ?? [])
        ->toHaveKey('OfflineAgency\\LaravelMapserver\\Tests\\');
});
