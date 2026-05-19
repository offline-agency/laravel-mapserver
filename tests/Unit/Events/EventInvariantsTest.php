<?php

declare(strict_types=1);

use Illuminate\Foundation\Events\Dispatchable;
use OfflineAgency\LaravelMapserver\Events\LayerToggled;
use OfflineAgency\LaravelMapserver\Events\MapFileLoaded;
use OfflineAgency\LaravelMapserver\Events\MapRendered;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;

const EVENT_CLASSES = [
    LayerToggled::class,
    MapFileLoaded::class,
    MapRendered::class,
    OgcRequestHandled::class,
];

it('every Event class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(EVENT_CLASSES);

it('every Event class lives in the Events namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Events');
})->with(EVENT_CLASSES);

it('every Event class uses the Dispatchable trait', function (string $class) {
    expect(in_array(Dispatchable::class, class_uses($class), true))
        ->toBeTrue();
})->with(EVENT_CLASSES);

it('every Event class declares only readonly public properties', function (string $class) {
    $props = (new ReflectionClass($class))->getProperties(ReflectionProperty::IS_PUBLIC);

    foreach ($props as $prop) {
        expect($prop->isReadOnly())->toBeTrue();
    }
})->with(EVENT_CLASSES);
