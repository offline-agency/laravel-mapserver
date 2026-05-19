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

it('tryFrom returns null for invalid version strings', function () {
    expect(WmsVersion::tryFrom('2.0.0'))->toBeNull()
        ->and(WmsVersion::tryFrom(''))->toBeNull();
});

it('every case has a SemVer-like backing value', function (WmsVersion $version) {
    expect($version->value)->toMatch('/^\d+\.\d+\.\d+$/');
})->with(WmsVersion::cases());

it('V130 is the latest supported WMS version', function () {
    expect(WmsVersion::V130->value)->toBe('1.3.0');
});

it('V111 maps to the legacy WMS 1.1.1 version', function () {
    expect(WmsVersion::V111->value)->toBe('1.1.1');
});
