<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\ClassInfo;

it('can be constructed with required fields', function () {
    $class = new ClassInfo(
        name: 'default',
        index: 0,
    );

    expect($class->name)->toBe('default')
        ->and($class->index)->toBe(0)
        ->and($class->expression)->toBeNull()
        ->and($class->minScaleDenom)->toBeNull()
        ->and($class->maxScaleDenom)->toBeNull();
});

it('can be constructed with all fields', function () {
    $class = new ClassInfo(
        name: 'cities',
        index: 1,
        expression: '([population] > 10000)',
        minScaleDenom: 1000.0,
        maxScaleDenom: 500000.0,
    );

    expect($class->name)->toBe('cities')
        ->and($class->index)->toBe(1)
        ->and($class->expression)->toBe('([population] > 10000)')
        ->and($class->minScaleDenom)->toBe(1000.0)
        ->and($class->maxScaleDenom)->toBe(500000.0);
});

it('converts to array', function () {
    $class = new ClassInfo(
        name: 'test',
        index: 0,
        expression: '([type] = "road")',
        minScaleDenom: 500.0,
        maxScaleDenom: null,
    );

    $array = $class->toArray();

    expect($array)->toHaveKeys(['name', 'index', 'expression', 'minScaleDenom', 'maxScaleDenom'])
        ->and($array['name'])->toBe('test')
        ->and($array['expression'])->toBe('([type] = "road")')
        ->and($array['minScaleDenom'])->toBe(500.0)
        ->and($array['maxScaleDenom'])->toBeNull();
});

it('serialises a fully-null record', function () {
    $array = (new ClassInfo(name: 'minimal', index: 7))->toArray();

    expect($array)->toBe([
        'name' => 'minimal',
        'index' => 7,
        'expression' => null,
        'minScaleDenom' => null,
        'maxScaleDenom' => null,
    ]);
});

it('preserves zero scale denominators in the array shape', function () {
    $array = (new ClassInfo(
        name: 'edge',
        index: 0,
        minScaleDenom: 0.0,
        maxScaleDenom: 0.0,
    ))->toArray();

    expect($array['minScaleDenom'])->toBe(0.0)
        ->and($array['maxScaleDenom'])->toBe(0.0);
});

it('exposes only the documented keys', function () {
    expect(array_keys((new ClassInfo('x', 0))->toArray()))
        ->toBe(['name', 'index', 'expression', 'minScaleDenom', 'maxScaleDenom']);
});

it('preserves an empty-string name and zero index', function () {
    $class = new ClassInfo(name: '', index: 0);

    expect($class->name)->toBe('')
        ->and($class->index)->toBe(0);
});

it('round-trips name and expression through toArray', function (string $name, string $expression) {
    $array = (new ClassInfo(name: $name, index: 0, expression: $expression))->toArray();

    expect($array['name'])->toBe($name)
        ->and($array['expression'])->toBe($expression);
})->with([
    ['cities', '([population] > 10000)'],
    ['roads', '([type] = "highway")'],
    ['default', ''],
]);
