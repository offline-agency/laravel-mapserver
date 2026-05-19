<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use OfflineAgency\LaravelMapserver\Http\Controllers\OpenApiController;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

it('spec() returns a JsonResponse with application/json content type', function () {
    config()->set('mapserver.ogc.prefix', 'mapserver');

    $response = (new OpenApiController)->spec(Request::create('/spec', 'GET'));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBe('application/json');
});

it('spec() body decodes as an array with the documented top-level keys', function () {
    config()->set('mapserver.ogc.prefix', 'mapserver');

    $response = (new OpenApiController)->spec(Request::create('/spec', 'GET'));
    $body = json_decode((string) $response->getContent(), true);

    expect($body)->toBeArray()
        ->and($body)->toHaveKeys(['openapi', 'info', 'paths']);
});

it('spec() substitutes the configured ogc.prefix into the servers variable', function () {
    config()->set('mapserver.ogc.prefix', 'custom-prefix');

    $response = (new OpenApiController)->spec(Request::create('/spec', 'GET'));
    $body = json_decode((string) $response->getContent(), true);

    expect($body['servers'][0]['variables']['prefix']['default'])
        ->toBe('custom-prefix');
});

it('spec() falls back to "mapserver" when no ogc.prefix is configured', function () {
    config()->set('mapserver.ogc.prefix', null);

    $response = (new OpenApiController)->spec(Request::create('/spec', 'GET'));
    $body = json_decode((string) $response->getContent(), true);

    expect($body['servers'][0]['variables']['prefix']['default'])
        ->toBe('mapserver');
});

it('class is final', function () {
    expect((new ReflectionClass(OpenApiController::class))->isFinal())->toBeTrue();
});

it('exposes spec() and ui() as public methods', function () {
    $reflection = new ReflectionClass(OpenApiController::class);

    expect($reflection->getMethod('spec')->isPublic())->toBeTrue()
        ->and($reflection->getMethod('ui')->isPublic())->toBeTrue();
});

it('ui() requires the openapi.spec named route to resolve', function () {
    // ui() calls route('mapserver.openapi.spec'); without that registered we expect a routing error.
    expect(fn () => (new OpenApiController)->ui())
        ->toThrow(RouteNotFoundException::class);
});

it('ui() returns a 200 HTML response when the spec route is registered', function () {
    Route::get('/openapi-spec', fn () => 'x')
        ->name('mapserver.openapi.spec');

    $response = (new OpenApiController)->ui();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toBe('text/html');
});

it('ui() HTML embeds the swagger UI bundle', function () {
    Route::get('/openapi-spec', fn () => 'x')
        ->name('mapserver.openapi.spec');

    $body = (string) (new OpenApiController)->ui()->getContent();

    expect($body)
        ->toContain('SwaggerUIBundle')
        ->toContain('swagger-ui-dist@5')
        ->toContain('<title>Laravel MapServer');
});

it('spec() preserves a pretty-printed JSON body', function () {
    $body = (string) (new OpenApiController)->spec(Request::create('/', 'GET'))->getContent();

    expect($body)->toContain("\n  ")
        ->and(json_decode($body, true))->toBeArray();
});
