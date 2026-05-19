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

    it('reports an info block with title and version', function () {
        $info = $this->get('/mapserver/api-docs')->json('info');

        expect($info)->toHaveKey('title')
            ->and($info)->toHaveKey('version')
            ->and((string) $info['title'])->not->toBe('')
            ->and((string) $info['version'])->not->toBe('');
    });

    it('uses pretty-printed JSON for the spec response', function () {
        $body = (string) $this->get('/mapserver/api-docs')->getContent();

        // Pretty-printed output contains line breaks between top-level keys.
        expect($body)->toContain("\n");
    });

    it('exposes a non-empty list of paths', function () {
        $paths = $this->get('/mapserver/api-docs')->json('paths');

        expect($paths)->toBeArray()
            ->and(count($paths))->toBeGreaterThanOrEqual(4);
    });

    it('returns JSON content with unescaped slashes', function () {
        $body = (string) $this->get('/mapserver/api-docs')->getContent();

        expect($body)->toContain('/wms')
            ->not->toContain('\\/wms');
    });

    it('keeps swagger ui bundled assets pinned to a known major version', function () {
        $html = (string) $this->get('/mapserver/api-docs/ui')->getContent();

        expect($html)
            ->toContain('swagger-ui-dist@5')
            ->toContain('SwaggerUIStandalonePreset');
    });

    it('embeds the spec URL via the named route into the UI', function () {
        $html = (string) $this->get('/mapserver/api-docs/ui')->getContent();

        expect($html)->toContain('/mapserver/api-docs');
    });

    it('spec response paths include WMS, WFS, map and legend endpoints', function () {
        $paths = $this->get('/mapserver/api-docs')->json('paths');

        expect(array_keys($paths))
            ->toContain('/wms')
            ->toContain('/wfs')
            ->toContain('/map')
            ->toContain('/legend');
    });

    it('each WMS/WFS path declares GET as a supported operation', function () {
        $paths = $this->get('/mapserver/api-docs')->json('paths');

        expect($paths['/wms'])->toHaveKey('get')
            ->and($paths['/wfs'])->toHaveKey('get');
    });

    it('spec response includes a non-empty info.description', function () {
        $info = $this->get('/mapserver/api-docs')->json('info');

        expect((string) ($info['description'] ?? ''))->not->toBe('');
    });

    it('UI HTML references the openapi spec endpoint by name', function () {
        $html = (string) $this->get('/mapserver/api-docs/ui')->getContent();

        expect($html)
            ->toContain('url:')
            ->toContain('/mapserver/api-docs');
    });
});
