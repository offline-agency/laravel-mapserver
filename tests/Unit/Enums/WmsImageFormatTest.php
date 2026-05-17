<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\WmsImageFormat;

it('has the correct number of cases', function () {
    expect(WmsImageFormat::cases())->toHaveCount(4);
});

it('can be created from string value', function (string $value, WmsImageFormat $expected) {
    expect(WmsImageFormat::from($value))->toBe($expected);
})->with([
    ['image/png', WmsImageFormat::Png],
    ['image/png8', WmsImageFormat::Png8],
    ['image/jpeg', WmsImageFormat::Jpeg],
    ['image/gif', WmsImageFormat::Gif],
]);

it('resolves from legacy integer ID', function (int $id, WmsImageFormat $expected) {
    expect(WmsImageFormat::fromLegacyId($id))->toBe($expected);
})->with([
    [1, WmsImageFormat::Png],
    [2, WmsImageFormat::Png8],
    [3, WmsImageFormat::Jpeg],
    [4, WmsImageFormat::Gif],
]);

it('defaults to PNG for unknown legacy IDs', function (int $id) {
    expect(WmsImageFormat::fromLegacyId($id))->toBe(WmsImageFormat::Png);
})->with([0, 5, 99, -1]);
