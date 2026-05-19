<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use OfflineAgency\LaravelMapserver\Console\InstallCommand;
use OfflineAgency\LaravelMapserver\Console\ListLayersCommand;
use OfflineAgency\LaravelMapserver\Console\ValidateMapFileCommand;

const CONSOLE_CLASSES = [
    InstallCommand::class,
    ListLayersCommand::class,
    ValidateMapFileCommand::class,
];

it('every console command class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(CONSOLE_CLASSES);

it('every console command extends Illuminate Command', function (string $class) {
    expect((new ReflectionClass($class))->isSubclassOf(Command::class))->toBeTrue();
})->with(CONSOLE_CLASSES);

it('every console command lives in the Console namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Console');
})->with(CONSOLE_CLASSES);

it('every console command declares a mapserver: prefixed signature', function (string $class) {
    $signature = (new ReflectionClass($class))->getProperty('signature')->getValue(new $class);

    expect((string) $signature)->toStartWith('mapserver:');
})->with(CONSOLE_CLASSES);

it('every console command declares a non-empty description', function (string $class) {
    $description = (new ReflectionClass($class))->getProperty('description')->getValue(new $class);

    expect((string) $description)->not->toBe('');
})->with(CONSOLE_CLASSES);
