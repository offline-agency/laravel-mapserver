<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Http\Middleware\ValidateOgcRequest;
use Symfony\Component\HttpFoundation\Response;

it('passes the request through when SERVICE is WMS', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => 'WMS']);

    $response = $middleware->handle($request, fn () => new Response('ok'));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toBe('ok');
});

it('passes the request through when SERVICE is WFS (case-insensitive)', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => 'wfs']);

    $response = $middleware->handle($request, fn () => new Response('ok'));

    expect($response->getStatusCode())->toBe(200);
});

it('returns a 400 XML ServiceExceptionReport when SERVICE is missing', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET');

    $response = $middleware->handle($request, fn () => new Response('should not reach'));

    expect($response->getStatusCode())->toBe(400)
        ->and($response->headers->get('Content-Type'))->toBe('application/xml')
        ->and($response->getContent())->toContain('<ServiceExceptionReport>')
        ->and($response->getContent())->toContain('Missing or invalid SERVICE');
});

it('returns a 400 when SERVICE is unknown', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => 'WCS']);

    $response = $middleware->handle($request, fn () => new Response('should not reach'));

    expect($response->getStatusCode())->toBe(400);
});

it('treats lowercase wms as WMS via case-insensitive matching', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => 'wms']);

    $response = $middleware->handle($request, fn () => new Response('ok'));

    expect($response->getStatusCode())->toBe(200);
});

it('treats mixed-case Wfs as WFS via case-insensitive matching', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => 'Wfs']);

    $response = $middleware->handle($request, fn () => new Response('ok'));

    expect($response->getStatusCode())->toBe(200);
});

it('does not call the next middleware when validation fails', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET');

    $called = false;
    $middleware->handle($request, function () use (&$called) {
        $called = true;

        return new Response('ok');
    });

    expect($called)->toBeFalse();
});

it('does call the next middleware when validation passes', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => 'WFS']);

    $called = false;
    $middleware->handle($request, function () use (&$called) {
        $called = true;

        return new Response('ok');
    });

    expect($called)->toBeTrue();
});

it('returns a 400 for an empty SERVICE string', function () {
    $middleware = new ValidateOgcRequest;
    $request = Request::create('/ogc', 'GET', ['SERVICE' => '']);

    $response = $middleware->handle($request, fn () => new Response('should not reach'));

    expect($response->getStatusCode())->toBe(400);
});
