<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;

it('can be constructed with coordinates', function () {
    $bbox = new BoundingBox(minX: -180.0, minY: -90.0, maxX: 180.0, maxY: 90.0);

    expect($bbox->minX)->toBe(-180.0)
        ->and($bbox->minY)->toBe(-90.0)
        ->and($bbox->maxX)->toBe(180.0)
        ->and($bbox->maxY)->toBe(90.0);
});

it('calculates width and height', function () {
    $bbox = new BoundingBox(minX: 0.0, minY: 0.0, maxX: 100.0, maxY: 50.0);

    expect($bbox->width())->toBe(100.0)
        ->and($bbox->height())->toBe(50.0);
});

it('calculates center', function () {
    $bbox = new BoundingBox(minX: 0.0, minY: 0.0, maxX: 100.0, maxY: 50.0);

    expect($bbox->center())->toBe([50.0, 25.0]);
});

it('applies padding via clone', function () {
    $bbox = new BoundingBox(minX: 10.0, minY: 20.0, maxX: 30.0, maxY: 40.0);
    $padded = $bbox->withPadding(5.0);

    expect($padded)->not->toBe($bbox)
        ->and($padded->minX)->toBe(5.0)
        ->and($padded->minY)->toBe(15.0)
        ->and($padded->maxX)->toBe(35.0)
        ->and($padded->maxY)->toBe(45.0);
});

it('checks containment', function () {
    $outer = new BoundingBox(minX: 0.0, minY: 0.0, maxX: 100.0, maxY: 100.0);
    $inner = new BoundingBox(minX: 10.0, minY: 10.0, maxX: 90.0, maxY: 90.0);

    expect($outer->contains($inner))->toBeTrue()
        ->and($inner->contains($outer))->toBeFalse();
});

it('checks intersection', function () {
    $a = new BoundingBox(minX: 0.0, minY: 0.0, maxX: 50.0, maxY: 50.0);
    $b = new BoundingBox(minX: 25.0, minY: 25.0, maxX: 75.0, maxY: 75.0);
    $c = new BoundingBox(minX: 60.0, minY: 60.0, maxX: 100.0, maxY: 100.0);

    expect($a->intersects($b))->toBeTrue()
        ->and($a->intersects($c))->toBeFalse();
});

it('converts to array', function () {
    $bbox = new BoundingBox(minX: 1.0, minY: 2.0, maxX: 3.0, maxY: 4.0);

    expect($bbox->toArray())->toBe([1.0, 2.0, 3.0, 4.0]);
});

it('throws when minX is greater than maxX', function () {
    new BoundingBox(minX: 100.0, minY: 0.0, maxX: 50.0, maxY: 50.0);
})->throws(InvalidArgumentException::class, 'minX');

it('throws when minY is greater than maxY', function () {
    new BoundingBox(minX: 0.0, minY: 100.0, maxX: 50.0, maxY: 50.0);
})->throws(InvalidArgumentException::class, 'minY');

it('allows equal min and max values', function () {
    $bbox = new BoundingBox(minX: 0.0, minY: 0.0, maxX: 0.0, maxY: 0.0);

    expect($bbox->width())->toBe(0.0)
        ->and($bbox->height())->toBe(0.0);
});
