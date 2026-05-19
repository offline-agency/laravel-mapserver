<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\Status;

it('has the correct number of cases', function () {
    expect(Status::cases())->toHaveCount(3);
});

it('converts to mapscript int and back', function (Status $status, int $expected) {
    expect($status->toMapScript())->toBe($expected);
    expect(Status::fromMapScript($expected))->toBe($status);
})->with([
    [Status::On, 1],
    [Status::Off, 0],
    [Status::Default, 2],
]);

it('throws ValueError for unknown mapscript value', function () {
    Status::fromMapScript(99);
})->throws(ValueError::class, 'Unknown MapScript status: 99');

it('can be created from a string value', function (string $value, Status $expected) {
    expect(Status::from($value))->toBe($expected);
})->with([
    ['on', Status::On],
    ['off', Status::Off],
    ['default', Status::Default],
]);

it('tryFrom returns null for unknown string values', function () {
    expect(Status::tryFrom('maybe'))->toBeNull();
});

it('mapscript IDs span 0..2', function () {
    $ids = array_map(fn (Status $s) => $s->toMapScript(), Status::cases());
    sort($ids);

    expect($ids)->toBe([0, 1, 2]);
});

it('every case has a non-empty string value', function (Status $status) {
    expect($status->value)->not->toBe('');
})->with(Status::cases());
