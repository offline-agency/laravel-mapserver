<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Enums\ImageMode;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\MapUnit;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Enums\Status;
use OfflineAgency\LaravelMapserver\Enums\WmsImageFormat;
use OfflineAgency\LaravelMapserver\Enums\WmsVersion;

const ENUM_CLASSES = [
    ConnectionType::class,
    ImageMode::class,
    LayerType::class,
    MapUnit::class,
    OgcService::class,
    OutputFormatType::class,
    Status::class,
    WmsImageFormat::class,
    WmsVersion::class,
];

it('every enum class is declared as an enum', function (string $class) {
    expect((new ReflectionClass($class))->isEnum())->toBeTrue();
})->with(ENUM_CLASSES);

it('every enum class is string-backed', function (string $class) {
    $reflection = new ReflectionEnum($class);

    expect($reflection->isBacked())->toBeTrue()
        ->and((string) $reflection->getBackingType())->toBe('string');
})->with(ENUM_CLASSES);

it('every enum lives in the Enums namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Enums');
})->with(ENUM_CLASSES);

it('every enum exposes at least one case', function (string $class) {
    $reflection = new ReflectionEnum($class);

    expect($reflection->getCases())->not->toBeEmpty();
})->with(ENUM_CLASSES);

it('all enum case values are unique within their enum', function (string $class) {
    $values = array_map(fn ($c) => $c->getBackingValue(), (new ReflectionEnum($class))->getCases());

    expect($values)->toBe(array_unique($values));
})->with(ENUM_CLASSES);
