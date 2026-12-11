<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\MapServerManager;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;

beforeEach(function () {
    config()->set('mapserver.maps.main.mapfile', (string) realpath(__DIR__.'/../Fixtures/render.map'));
});

it('binds MapRendererInterface to the renderer of the current connection', function () {
    $renderer = app(MapRendererInterface::class);

    expect($renderer)->toBeInstanceOf(MapRenderer::class)
        ->and($renderer)->toBe(app(MapServerManager::class)->renderer());
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('binds the concrete MapRenderer to the same renderer, which renders the fixture', function () {
    $renderer = app(MapRenderer::class);

    expect($renderer)->toBe(app(MapRendererInterface::class))
        ->and($renderer->render()->mimeType)->toBe('image/png');
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
