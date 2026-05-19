<?php

declare(strict_types=1);
use OfflineAgency\LaravelMapserver\Exceptions\MapServerException;

arch('all source files use strict types')
    ->expect('OfflineAgency\LaravelMapserver')
    ->toUseStrictTypes();

arch('data objects are readonly')
    ->expect('OfflineAgency\LaravelMapserver\Data')
    ->toBeReadonly();

arch('data objects are final')
    ->expect('OfflineAgency\LaravelMapserver\Data')
    ->toBeFinal();

arch('enums are in Enums namespace')
    ->expect('OfflineAgency\LaravelMapserver\Enums')
    ->toBeEnums();

arch('contracts are interfaces')
    ->expect('OfflineAgency\LaravelMapserver\Contracts')
    ->toBeInterfaces();

arch('exceptions extend MapServerException')
    ->expect('OfflineAgency\LaravelMapserver\Exceptions')
    ->toExtend(MapServerException::class)
    ->ignoring(MapServerException::class);

arch('services are final')
    ->expect('OfflineAgency\LaravelMapserver\Services')
    ->toBeFinal();

arch('controllers are final')
    ->expect('OfflineAgency\LaravelMapserver\Http\Controllers')
    ->toBeFinal();

arch('http requests are final')
    ->expect('OfflineAgency\LaravelMapserver\Http\Requests')
    ->toBeFinal();

arch('http resources are final')
    ->expect('OfflineAgency\LaravelMapserver\Http\Resources')
    ->toBeFinal();

arch('console commands are final')
    ->expect('OfflineAgency\LaravelMapserver\Console')
    ->toBeFinal();

arch('filament classes are final')
    ->expect('OfflineAgency\LaravelMapserver\Filament')
    ->toBeFinal();

arch('events are final')
    ->expect('OfflineAgency\LaravelMapserver\Events')
    ->toBeFinal();

arch('no debugging statements')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();
