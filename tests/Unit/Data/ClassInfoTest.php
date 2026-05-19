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
