<?php

declare(strict_types=1);
use Illuminate\Console\Command;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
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

arch('http requests extend Laravel FormRequest')
    ->expect('OfflineAgency\LaravelMapserver\Http\Requests')
    ->toExtend(FormRequest::class);

arch('http resources extend Laravel JsonResource')
    ->expect('OfflineAgency\LaravelMapserver\Http\Resources')
    ->toExtend(JsonResource::class);

arch('console commands extend Laravel Command')
    ->expect('OfflineAgency\LaravelMapserver\Console')
    ->toExtend(Command::class);

arch('source files do not depend on Symfony VarDumper')
    ->expect('OfflineAgency\LaravelMapserver')
    ->not->toUse('Symfony\Component\VarDumper');

arch('exception classes are final')
    ->expect('OfflineAgency\LaravelMapserver\Exceptions')
    ->toBeFinal()
    ->ignoring(MapServerException::class);

arch('contracts are not implemented in the Contracts namespace itself')
    ->expect('OfflineAgency\LaravelMapserver\Contracts')
    ->not->toBeClasses();

arch('enums declare a backing string type')
    ->expect('OfflineAgency\LaravelMapserver\Enums')
    ->toBeStringBackedEnums();

arch('data namespace exposes no traits')
    ->expect('OfflineAgency\LaravelMapserver\Data')
    ->not->toBeTraits();

arch('events namespace exposes no traits')
    ->expect('OfflineAgency\LaravelMapserver\Events')
    ->not->toBeTraits();
