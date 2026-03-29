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
