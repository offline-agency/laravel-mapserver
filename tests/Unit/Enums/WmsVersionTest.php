<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\WmsVersion;

it('has the correct number of cases', function () {
    expect(WmsVersion::cases())->toHaveCount(2);
});

it('can be created from string value', function (string $value, WmsVersion $expected) {
    expect(WmsVersion::from($value))->toBe($expected);
})->with([
    ['1.1.1', WmsVersion::V111],
    ['1.3.0', WmsVersion::V130],
]);

it('resolves from legacy integer ID', function (int $id, WmsVersion $expected) {
    expect(WmsVersion::fromLegacyId($id))->toBe($expected);
})->with([
    [1, WmsVersion::V111],
    [2, WmsVersion::V130],
]);

it('defaults to 1.3.0 for unknown legacy IDs', function (int $id) {
    expect(WmsVersion::fromLegacyId($id))->toBe(WmsVersion::V130);
})->with([0, 3, 99, -1]);
