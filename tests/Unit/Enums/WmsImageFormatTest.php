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
    'AGG PNG 24 bit' => [1, WmsImageFormat::Png],
    'AGG PNG (PC256)' => [2, WmsImageFormat::Png8],
    'AGG JPG' => [3, WmsImageFormat::Jpeg],
    'PNG 8 bit (PC256)' => [4, WmsImageFormat::Png8],
    'PNG 24 bit' => [5, WmsImageFormat::Png],
    'PNG 32 bit Trasp' => [6, WmsImageFormat::Png],
    'AGG Q' => [7, WmsImageFormat::Png8],
    'AGG PNG quantized' => [9, WmsImageFormat::Png8],
]);

it('maps no legacy ID to GIF, which MapServer 8 cannot render', function () {
    foreach (range(-1, 20) as $id) {
        expect(WmsImageFormat::fromLegacyId($id))->not->toBe(WmsImageFormat::Gif);
    }
});

it('defaults to PNG for unknown legacy IDs', function (int $id) {
    expect(WmsImageFormat::fromLegacyId($id))->toBe(WmsImageFormat::Png);
})->with([0, 8, 99, -1]);

it('every case has an image/* mime-type value', function (WmsImageFormat $format) {
    expect($format->value)->toStartWith('image/');
})->with(WmsImageFormat::cases());

it('tryFrom returns null for unsupported format strings', function () {
    expect(WmsImageFormat::tryFrom('image/bmp'))->toBeNull()
        ->and(WmsImageFormat::tryFrom('text/html'))->toBeNull();
});
