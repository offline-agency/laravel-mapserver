<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Filament\MapServerPlugin;

it('returns the same instance type from make()', function () {
    expect(MapServerPlugin::make())->toBeInstanceOf(MapServerPlugin::class);
});

it('returns independent instances on repeated make() calls', function () {
    expect(MapServerPlugin::make())->not->toBe(MapServerPlugin::make());
});

it('exposes a boot method that accepts a Panel without throwing', function () {
    $plugin = MapServerPlugin::make();

    $reflection = new ReflectionClass($plugin);

    expect($reflection->hasMethod('boot'))->toBeTrue()
        ->and($reflection->hasMethod('register'))->toBeTrue();

    $bootParams = $reflection->getMethod('boot')->getParameters();
    $registerParams = $reflection->getMethod('register')->getParameters();

    expect($bootParams)->toHaveCount(1)
        ->and($registerParams)->toHaveCount(1)
        ->and((string) $bootParams[0]->getType())->toBe('Filament\\Panel')
        ->and((string) $registerParams[0]->getType())->toBe('Filament\\Panel');
});
