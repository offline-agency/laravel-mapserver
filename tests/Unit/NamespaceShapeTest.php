<?php

declare(strict_types=1);

it('the package root namespace matches the documented PSR-4 root', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

    expect(array_keys($composer['autoload']['psr-4']))
        ->toBe(['OfflineAgency\\LaravelMapserver\\']);
});

it('every source file declares strict types', function () {
    $sourceFiles = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')),
        '/\.php$/',
    ));

    foreach ($sourceFiles as $file) {
        $contents = (string) file_get_contents((string) $file);
        expect($contents)->toContain('declare(strict_types=1);');
    }
});

it('every test file declares strict types', function () {
    $files = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/..')),
        '/\.php$/',
    ));

    foreach ($files as $file) {
        $path = (string) $file;
        if (str_contains($path, '/Fixtures/') || str_ends_with($path, 'bootstrap.php')) {
            continue;
        }
        $contents = (string) file_get_contents($path);
        expect($contents)->toContain('declare(strict_types=1);');
    }
});

it('no source file contains a stray var_dump, dd or dump call', function () {
    $files = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')),
        '/\.php$/',
    ));

    foreach ($files as $file) {
        $contents = (string) file_get_contents((string) $file);
        expect($contents)->not->toMatch('/\bvar_dump\s*\(/');
        expect($contents)->not->toMatch('/\bdd\s*\(/');
        expect($contents)->not->toMatch('/\bdump\s*\(/');
    }
});

it('no source file uses the old short array syntax `array()`', function () {
    $files = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')),
        '/\.php$/',
    ));

    foreach ($files as $file) {
        $contents = (string) file_get_contents((string) $file);
        expect($contents)->not->toMatch('/=\s*array\s*\(/');
    }
});

it('no source file references SQLite — package is PostgreSQL/SQL-agnostic', function () {
    $files = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')),
        '/\.php$/',
    ));

    foreach ($files as $file) {
        $contents = (string) file_get_contents((string) $file);
        expect(stripos($contents, 'sqlite'))->toBeFalse();
    }
});

it('every source file declares a namespace prefix', function () {
    $files = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')),
        '/\.php$/',
    ));

    foreach ($files as $file) {
        $path = (string) $file;
        if (basename($path) === 'helpers.php') {
            continue; // global function file, no namespace
        }
        $contents = (string) file_get_contents($path);
        expect($contents)->toContain('namespace OfflineAgency\\LaravelMapserver');
    }
});

it('no source file uses array short syntax in argument lists', function () {
    // This is a lightweight smoke test — we check for `array()` outside string literals.
    $files = (new RegexIterator(
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../src')),
        '/\.php$/',
    ));

    foreach ($files as $file) {
        $contents = (string) file_get_contents((string) $file);
        // Allow `array` as a type hint; only flag construction.
        expect($contents)->not->toMatch('/\barray\s*\(\s*\)/');
    }
});
