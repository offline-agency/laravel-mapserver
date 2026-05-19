<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

beforeEach(function () {
    $this->spec = Yaml::parseFile(__DIR__.'/../../docs/openapi.yaml');
});

it('declares an OpenAPI 3.1.0 spec', function () {
    expect($this->spec['openapi'])->toBe('3.1.0');
});

it('has a non-empty info.title and info.version', function () {
    expect((string) $this->spec['info']['title'])->not->toBe('')
        ->and((string) $this->spec['info']['version'])->not->toBe('');
});

it('declares a servers array with a prefix variable', function () {
    expect($this->spec['servers'])->toBeArray()
        ->and($this->spec['servers'][0]['variables']['prefix']['default'])->toBe('mapserver');
});

it('declares the four operational paths', function () {
    $paths = array_keys($this->spec['paths']);

    expect($paths)
        ->toContain('/wms')
        ->toContain('/wfs')
        ->toContain('/map')
        ->toContain('/legend');
});

it('every documented path declares at least one HTTP operation', function () {
    foreach ($this->spec['paths'] as $path => $operations) {
        $methods = array_intersect_key($operations, array_flip(['get', 'post', 'put', 'patch', 'delete']));
        expect($methods)->not->toBeEmpty();
    }
});

it('the WMS and WFS paths support GET', function () {
    expect($this->spec['paths']['/wms'])->toHaveKey('get')
        ->and($this->spec['paths']['/wfs'])->toHaveKey('get');
});

it('every operation declares at least one response code', function () {
    foreach ($this->spec['paths'] as $path => $operations) {
        foreach ($operations as $method => $op) {
            if (! in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                continue;
            }
            expect((array) ($op['responses'] ?? []))->not->toBeEmpty();
        }
    }
});

it('every operation declares a summary or description', function () {
    foreach ($this->spec['paths'] as $path => $operations) {
        foreach ($operations as $method => $op) {
            if (! in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                continue;
            }
            $hasSummary = ! empty($op['summary'] ?? null);
            $hasDescription = ! empty($op['description'] ?? null);
            expect($hasSummary || $hasDescription)->toBeTrue();
        }
    }
});
