<?php

declare(strict_types=1);

use Filament\Panel;
use OfflineAgency\LaravelMapserver\Filament\MapServerPlugin;
use OfflineAgency\LaravelMapserver\Filament\Pages\MapViewer;
use OfflineAgency\LaravelMapserver\Filament\Widgets\LayerStatsWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\MapPreviewWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\OgcRequestsWidget;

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

it('register and boot both return void', function () {
    $reflection = new ReflectionClass(MapServerPlugin::class);

    expect((string) $reflection->getMethod('register')->getReturnType())->toBe('void')
        ->and((string) $reflection->getMethod('boot')->getReturnType())->toBe('void');
});

it('getId is always "mapserver"', function () {
    expect(MapServerPlugin::make()->getId())->toBe('mapserver');
});

it('make() returns a MapServerPlugin instance every time', function () {
    foreach (range(1, 5) as $_) {
        expect(MapServerPlugin::make())->toBeInstanceOf(MapServerPlugin::class);
    }
});

it('register() wires the page and widgets into the panel', function () {
    $panel = Mockery::mock(Panel::class);
    $panel->shouldReceive('pages')
        ->once()
        ->with(Mockery::on(fn ($pages) => is_array($pages) && in_array(MapViewer::class, $pages, true)))
        ->andReturnSelf();
    $panel->shouldReceive('widgets')
        ->once()
        ->with(Mockery::on(function ($widgets) {
            return is_array($widgets)
                && in_array(MapPreviewWidget::class, $widgets, true)
                && in_array(LayerStatsWidget::class, $widgets, true)
                && in_array(OgcRequestsWidget::class, $widgets, true);
        }))
        ->andReturnSelf();

    MapServerPlugin::make()->register($panel);

    expect(true)->toBeTrue();
});

it('boot() can be invoked with a Panel without raising errors', function () {
    $panel = Mockery::mock(Panel::class);

    MapServerPlugin::make()->boot($panel);

    expect(true)->toBeTrue();
});

it('make() is a static factory returning self', function () {
    $reflection = (new ReflectionClass(MapServerPlugin::class))->getMethod('make');

    expect($reflection->isStatic())->toBeTrue()
        ->and($reflection->isPublic())->toBeTrue()
        ->and((string) $reflection->getReturnType())->toBe(MapServerPlugin::class);
});
