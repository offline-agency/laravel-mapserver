<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use OfflineAgency\LaravelMapserver\Http\Requests\WfsRequest;
use OfflineAgency\LaravelMapserver\Http\Requests\WmsRequest;

it('authorizes any caller', function () {
    expect((new WfsRequest)->authorize())->toBeTrue();
});

it('passes with the required SERVICE and REQUEST', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WFS', 'REQUEST' => 'GetFeature'],
        (new WfsRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when SERVICE or REQUEST is missing', function () {
    $validator = Validator::make([], (new WfsRequest)->rules());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('SERVICE'))->toBeTrue()
        ->and($validator->errors()->has('REQUEST'))->toBeTrue();
});

it('accepts an optional VERSION', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WFS', 'REQUEST' => 'GetFeature', 'VERSION' => '2.0.0'],
        (new WfsRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('rejects non-string SERVICE', function () {
    $validator = Validator::make(
        ['SERVICE' => ['WFS'], 'REQUEST' => 'GetFeature'],
        (new WfsRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('SERVICE'))->toBeTrue();
});

it('rejects non-string REQUEST', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WFS', 'REQUEST' => 100],
        (new WfsRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('REQUEST'))->toBeTrue();
});

it('exposes exactly three documented validation rules', function () {
    expect(array_keys((new WfsRequest)->rules()))->toBe(['SERVICE', 'REQUEST', 'VERSION']);
});

it('mirrors the WMS request rule shape', function () {
    expect((new WfsRequest)->rules())->toBe((new WmsRequest)->rules());
});

it('the SERVICE rule list is [required, string]', function () {
    expect((new WfsRequest)->rules()['SERVICE'])->toBe(['required', 'string']);
});

it('the REQUEST rule list is [required, string]', function () {
    expect((new WfsRequest)->rules()['REQUEST'])->toBe(['required', 'string']);
});

it('the VERSION rule list is [sometimes, string]', function () {
    expect((new WfsRequest)->rules()['VERSION'])->toBe(['sometimes', 'string']);
});
