<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\ImageMode;

it('has the correct number of cases', function () {
    expect(ImageMode::cases())->toHaveCount(7);
});

it('converts to mapscript int and back', function (ImageMode $mode, int $expected) {
    expect($mode->toMapScript())->toBe($expected);
    expect(ImageMode::fromMapScript($expected))->toBe($mode);
})->with([
    [ImageMode::PC256, 0],
    [ImageMode::RGB, 1],
    [ImageMode::RGBA, 2],
    [ImageMode::Int16, 3],
    [ImageMode::Float32, 4],
    [ImageMode::Byte, 5],
    [ImageMode::Feature, 6],
]);

it('throws ValueError for unknown mapscript value', function () {
    ImageMode::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript image mode: 99');

it('can be created from a string value', function (string $value, ImageMode $expected) {
    expect(ImageMode::from($value))->toBe($expected);
})->with([
    ['pc256', ImageMode::PC256],
    ['rgb', ImageMode::RGB],
    ['rgba', ImageMode::RGBA],
    ['int16', ImageMode::Int16],
    ['float32', ImageMode::Float32],
    ['byte', ImageMode::Byte],
    ['feature', ImageMode::Feature],
]);

it('tryFrom returns null for unknown string values', function () {
    expect(ImageMode::tryFrom('hdr'))->toBeNull();
});

it('mapscript IDs are contiguous integers starting at 0', function () {
    $ids = array_map(fn (ImageMode $m) => $m->toMapScript(), ImageMode::cases());
    sort($ids);

    expect($ids)->toBe(range(0, count(ImageMode::cases()) - 1));
});

it('every case has a non-empty string value', function (ImageMode $mode) {
    expect($mode->value)->not->toBe('');
})->with(ImageMode::cases());
