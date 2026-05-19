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

it('a box contains itself', function () {
    $bbox = new BoundingBox(0.0, 0.0, 10.0, 10.0);

    expect($bbox->contains($bbox))->toBeTrue();
});

it('a box intersects itself', function () {
    $bbox = new BoundingBox(0.0, 0.0, 10.0, 10.0);

    expect($bbox->intersects($bbox))->toBeTrue();
});

it('treats touching boxes as intersecting', function () {
    $a = new BoundingBox(0.0, 0.0, 10.0, 10.0);
    $b = new BoundingBox(10.0, 10.0, 20.0, 20.0);

    expect($a->intersects($b))->toBeTrue();
});

it('treats fully-disjoint boxes as non-intersecting in both axes', function () {
    $a = new BoundingBox(0.0, 0.0, 10.0, 10.0);
    $right = new BoundingBox(20.0, 0.0, 30.0, 10.0);
    $above = new BoundingBox(0.0, 20.0, 10.0, 30.0);

    expect($a->intersects($right))->toBeFalse()
        ->and($a->intersects($above))->toBeFalse();
});

it('does not contain a box that extends past any edge', function () {
    $outer = new BoundingBox(0.0, 0.0, 10.0, 10.0);

    $beyondRight = new BoundingBox(5.0, 0.0, 11.0, 10.0);
    $beyondTop = new BoundingBox(0.0, 5.0, 10.0, 11.0);
    $beyondLeft = new BoundingBox(-1.0, 0.0, 10.0, 10.0);
    $beyondBottom = new BoundingBox(0.0, -1.0, 10.0, 10.0);

    expect($outer->contains($beyondRight))->toBeFalse()
        ->and($outer->contains($beyondTop))->toBeFalse()
        ->and($outer->contains($beyondLeft))->toBeFalse()
        ->and($outer->contains($beyondBottom))->toBeFalse();
});

it('preserves the original box when applying padding (immutable)', function () {
    $bbox = new BoundingBox(0.0, 0.0, 10.0, 10.0);
    $padded = $bbox->withPadding(5.0);

    expect($bbox->toArray())->toBe([0.0, 0.0, 10.0, 10.0])
        ->and($padded)->not->toBe($bbox);
});

it('accepts negative padding to shrink the box', function () {
    $bbox = new BoundingBox(0.0, 0.0, 10.0, 10.0);
    $shrunk = $bbox->withPadding(-1.0);

    expect($shrunk->toArray())->toBe([1.0, 1.0, 9.0, 9.0]);
});

it('supports negative coordinates', function () {
    $bbox = new BoundingBox(-180.0, -90.0, 180.0, 90.0);

    expect($bbox->width())->toBe(360.0)
        ->and($bbox->height())->toBe(180.0)
        ->and($bbox->center())->toBe([0.0, 0.0]);
});

it('center is the geometric midpoint', function (float $minX, float $minY, float $maxX, float $maxY, array $expected) {
    $bbox = new BoundingBox($minX, $minY, $maxX, $maxY);

    expect($bbox->center())->toBe($expected);
})->with([
    [0.0, 0.0, 10.0, 10.0, [5.0, 5.0]],
    [-10.0, -10.0, 10.0, 10.0, [0.0, 0.0]],
    [5.0, 5.0, 5.0, 5.0, [5.0, 5.0]],
    [0.0, 0.0, 100.0, 0.0, [50.0, 0.0]],
]);

it('width and height handle fractional coordinates', function () {
    $bbox = new BoundingBox(0.5, 1.25, 10.75, 2.5);

    expect($bbox->width())->toBe(10.25)
        ->and($bbox->height())->toBe(1.25);
});

it('toArray order is [minX, minY, maxX, maxY]', function () {
    $bbox = new BoundingBox(1.0, 2.0, 3.0, 4.0);

    expect($bbox->toArray()[0])->toBe(1.0)
        ->and($bbox->toArray()[1])->toBe(2.0)
        ->and($bbox->toArray()[2])->toBe(3.0)
        ->and($bbox->toArray()[3])->toBe(4.0);
});

it('zero-padding produces an equal-valued but distinct box', function () {
    $bbox = new BoundingBox(1.0, 2.0, 3.0, 4.0);
    $padded = $bbox->withPadding(0.0);

    expect($padded->toArray())->toBe($bbox->toArray())
        ->and($padded)->not->toBe($bbox);
});
