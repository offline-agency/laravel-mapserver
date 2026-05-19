<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use OfflineAgency\LaravelMapserver\Http\Requests\WmsRequest;

it('authorizes any caller', function () {
    expect((new WmsRequest)->authorize())->toBeTrue();
});

it('passes with the required SERVICE and REQUEST', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WMS', 'REQUEST' => 'GetCapabilities'],
        (new WmsRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when SERVICE is missing', function () {
    $validator = Validator::make(
        ['REQUEST' => 'GetCapabilities'],
        (new WmsRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('SERVICE'))->toBeTrue();
});

it('fails when REQUEST is missing', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WMS'],
        (new WmsRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('REQUEST'))->toBeTrue();
});

it('accepts an optional VERSION', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WMS', 'REQUEST' => 'GetMap', 'VERSION' => '1.3.0'],
        (new WmsRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('rejects non-string SERVICE', function () {
    $validator = Validator::make(
        ['SERVICE' => ['WMS'], 'REQUEST' => 'GetCapabilities'],
        (new WmsRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('SERVICE'))->toBeTrue();
});

it('rejects non-string REQUEST', function () {
    $validator = Validator::make(
        ['SERVICE' => 'WMS', 'REQUEST' => 42],
        (new WmsRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('REQUEST'))->toBeTrue();
});

it('exposes exactly three documented validation rules', function () {
    expect(array_keys((new WmsRequest)->rules()))->toBe(['SERVICE', 'REQUEST', 'VERSION']);
});

it('the SERVICE rule list is [required, string]', function () {
    expect((new WmsRequest)->rules()['SERVICE'])->toBe(['required', 'string']);
});

it('the REQUEST rule list is [required, string]', function () {
    expect((new WmsRequest)->rules()['REQUEST'])->toBe(['required', 'string']);
});

it('the VERSION rule list is [sometimes, string]', function () {
    expect((new WmsRequest)->rules()['VERSION'])->toBe(['sometimes', 'string']);
});
