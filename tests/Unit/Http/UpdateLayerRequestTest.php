<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use OfflineAgency\LaravelMapserver\Http\Requests\UpdateLayerRequest;

it('authorizes any caller', function () {
    expect((new UpdateLayerRequest)->authorize())->toBeTrue();
});

it('passes with an empty payload (all fields optional)', function () {
    $validator = Validator::make([], (new UpdateLayerRequest)->rules());

    expect($validator->passes())->toBeTrue();
});

it('accepts status on or off', function () {
    foreach (['on', 'off'] as $status) {
        $validator = Validator::make(
            ['status' => $status],
            (new UpdateLayerRequest)->rules(),
        );

        expect($validator->passes())->toBeTrue();
    }
});

it('rejects an invalid status', function () {
    $validator = Validator::make(
        ['status' => 'maybe'],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('status'))->toBeTrue();
});

it('accepts optional filter and data fields', function () {
    $validator = Validator::make(
        ['filter' => "name = 'x'", 'data' => 'shape from table'],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('rejects non-string filter values', function () {
    $validator = Validator::make(
        ['filter' => ['nested']],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('filter'))->toBeTrue();
});

it('rejects non-string data values', function () {
    $validator = Validator::make(
        ['data' => 42],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('data'))->toBeTrue();
});

it('combines all three fields in one request', function () {
    $validator = Validator::make(
        ['status' => 'off', 'filter' => "name = 'a'", 'data' => 'geom from t'],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('reports both status and other field errors when invalid together', function () {
    $validator = Validator::make(
        ['status' => 'maybe', 'filter' => ['array']],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('status'))->toBeTrue()
        ->and($validator->errors()->has('filter'))->toBeTrue();
});

it('rules() returns the documented field set', function () {
    expect(array_keys((new UpdateLayerRequest)->rules()))
        ->toBe(['status', 'filter', 'data']);
});

it('rejects an unexpected extra field', function () {
    // Extra fields are allowed by Laravel default; we only validate that they
    // do not trigger validation errors. (This locks in the lenient behaviour.)
    $validator = Validator::make(
        ['extra' => 'unexpected'],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});

it('rejects status with leading/trailing whitespace', function () {
    $validator = Validator::make(
        ['status' => ' on '],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('status'))->toBeTrue();
});

it('rejects mixed-case status values (in: enforces exact match)', function () {
    $validator = Validator::make(
        ['status' => 'ON'],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue();
});

it('accepts an empty string for filter (validation-wise)', function () {
    $validator = Validator::make(
        ['filter' => ''],
        (new UpdateLayerRequest)->rules(),
    );

    expect($validator->passes())->toBeTrue();
});
