<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\OpenApiController;

it('does not register openapi routes when disabled', function () {
    expect(Route::has('mapserver.openapi.spec'))->toBeFalse();
    expect(Route::has('mapserver.openapi.ui'))->toBeFalse();
});

describe('with openapi enabled', function () {
    beforeEach(function () {
        Route::prefix('mapserver')
            ->group(function () {
                Route::get('/api-docs', [OpenApiController::class, 'spec'])
                    ->name('mapserver.openapi.spec');

                Route::get('/api-docs/ui', [OpenApiController::class, 'ui'])
                    ->name('mapserver.openapi.ui');
            });
    });

    it('returns valid openapi json from spec endpoint', function () {
        $response = $this->get('/mapserver/api-docs');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json');

        $json = $response->json();

        expect($json)->toHaveKey('openapi')
            ->and($json['openapi'])->toBe('3.1.0')
            ->and($json)->toHaveKey('info')
            ->and($json)->toHaveKey('paths');
    });

    it('contains all four endpoint paths in spec', function () {
        $response = $this->get('/mapserver/api-docs');

        $paths = array_keys($response->json('paths'));

        expect($paths)->toContain('/wms', '/wfs', '/map', '/legend');
    });

    it('applies configured prefix to server variable', function () {
        config(['mapserver.ogc.prefix' => 'custom-prefix']);

        $response = $this->get('/mapserver/api-docs');

        $servers = $response->json('servers');

        expect($servers[0]['variables']['prefix']['default'])->toBe('custom-prefix');
    });

    it('returns html with swagger-ui from ui endpoint', function () {
        $response = $this->get('/mapserver/api-docs/ui');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');

        expect($response->getContent())
            ->toContain('swagger-ui')
            ->toContain('SwaggerUIBundle');
    });
});
