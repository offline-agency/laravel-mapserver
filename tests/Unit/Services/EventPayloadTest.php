<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\LayerToggled;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;

it('LayerToggled exposes layers and action as readonly public properties', function () {
    $reflection = new ReflectionClass(LayerToggled::class);

    expect($reflection->hasProperty('layers'))->toBeTrue()
        ->and($reflection->hasProperty('action'))->toBeTrue()
        ->and($reflection->getProperty('layers')->isReadOnly())->toBeTrue()
        ->and($reflection->getProperty('action')->isReadOnly())->toBeTrue();
});

it('OgcRequestHandled exposes service, request, durationMs and successful as readonly', function () {
    $reflection = new ReflectionClass(OgcRequestHandled::class);

    foreach (['service', 'request', 'durationMs', 'successful'] as $name) {
        expect($reflection->hasProperty($name))->toBeTrue()
            ->and($reflection->getProperty($name)->isReadOnly())->toBeTrue();
    }
});

it('LayerToggled accepts a list of layer names and an action string', function () {
    $event = new LayerToggled(['foo', 'bar'], 'enable');

    expect($event->layers)->toBe(['foo', 'bar'])
        ->and($event->action)->toBe('enable');
});

it('OgcRequestHandled accepts service, request, duration, and a successful flag', function () {
    $event = new OgcRequestHandled(
        OgcService::Wms,
        'GETCAPABILITIES',
        12.34,
        true,
    );

    expect($event->service)->toBe(OgcService::Wms)
        ->and($event->request)->toBe('GETCAPABILITIES')
        ->and($event->durationMs)->toBe(12.34)
        ->and($event->successful)->toBeTrue();
});

it('OgcRequestHandled defaults successful to true', function () {
    $event = new OgcRequestHandled(
        OgcService::Wfs,
        'GETFEATURE',
        1.0,
    );

    expect($event->successful)->toBeTrue();
});

it('LayerToggled is dispatchable via the Dispatchable trait', function () {
    expect(method_exists(LayerToggled::class, 'dispatch'))->toBeTrue();
});

it('OgcRequestHandled is dispatchable via the Dispatchable trait', function () {
    expect(method_exists(OgcRequestHandled::class, 'dispatch'))->toBeTrue();
});

it('LayerToggled and OgcRequestHandled are final classes', function () {
    expect((new ReflectionClass(LayerToggled::class))->isFinal())->toBeTrue()
        ->and((new ReflectionClass(OgcRequestHandled::class))->isFinal())->toBeTrue();
});

it('LayerToggled action property is a non-nullable string', function () {
    $type = (new ReflectionClass(LayerToggled::class))->getProperty('action')->getType();

    expect((string) $type)->toBe('string')
        ->and($type->allowsNull())->toBeFalse();
});

it('LayerToggled layers property is a non-nullable array', function () {
    $type = (new ReflectionClass(LayerToggled::class))->getProperty('layers')->getType();

    expect((string) $type)->toBe('array')
        ->and($type->allowsNull())->toBeFalse();
});

it('OgcRequestHandled durationMs property is a non-nullable float', function () {
    $type = (new ReflectionClass(OgcRequestHandled::class))->getProperty('durationMs')->getType();

    expect((string) $type)->toBe('float')
        ->and($type->allowsNull())->toBeFalse();
});

it('OgcRequestHandled successful property is a non-nullable bool', function () {
    $type = (new ReflectionClass(OgcRequestHandled::class))->getProperty('successful')->getType();

    expect((string) $type)->toBe('bool')
        ->and($type->allowsNull())->toBeFalse();
});
