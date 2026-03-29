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
