<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapApiController;
use OfflineAgency\LaravelMapserver\Http\Controllers\MapServerController;
use OfflineAgency\LaravelMapserver\Http\Controllers\OpenApiController;
use OfflineAgency\LaravelMapserver\Http\Requests\RenderMapRequest;
use OfflineAgency\LaravelMapserver\Http\Requests\UpdateLayerRequest;
use OfflineAgency\LaravelMapserver\Http\Requests\WfsRequest;
use OfflineAgency\LaravelMapserver\Http\Requests\WmsRequest;
use OfflineAgency\LaravelMapserver\Http\Resources\FeatureResource;
use OfflineAgency\LaravelMapserver\Http\Resources\LayerResource;
use OfflineAgency\LaravelMapserver\Http\Resources\MapResource;

const HTTP_REQUEST_CLASSES = [
    RenderMapRequest::class,
    UpdateLayerRequest::class,
    WfsRequest::class,
    WmsRequest::class,
];

const HTTP_RESOURCE_CLASSES = [
    FeatureResource::class,
    LayerResource::class,
    MapResource::class,
];

const HTTP_CONTROLLER_CLASSES = [
    MapApiController::class,
    MapServerController::class,
    OpenApiController::class,
];

it('every HTTP request class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(HTTP_REQUEST_CLASSES);

it('every HTTP request extends FormRequest', function (string $class) {
    expect((new ReflectionClass($class))->isSubclassOf(FormRequest::class))->toBeTrue();
})->with(HTTP_REQUEST_CLASSES);

it('every HTTP request declares authorize() returning true', function (string $class) {
    expect((new $class)->authorize())->toBeTrue();
})->with(HTTP_REQUEST_CLASSES);

it('every HTTP request declares a rules() array', function (string $class) {
    expect((new $class)->rules())->toBeArray();
})->with(HTTP_REQUEST_CLASSES);

it('every HTTP resource class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(HTTP_RESOURCE_CLASSES);

it('every HTTP resource extends JsonResource', function (string $class) {
    expect((new ReflectionClass($class))->isSubclassOf(JsonResource::class))->toBeTrue();
})->with(HTTP_RESOURCE_CLASSES);

it('every HTTP controller class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(HTTP_CONTROLLER_CLASSES);

it('every HTTP controller extends the Laravel Controller base class', function (string $class) {
    expect((new ReflectionClass($class))->isSubclassOf(Controller::class))->toBeTrue();
})->with(HTTP_CONTROLLER_CLASSES);

it('every HTTP class lives in the Http namespace tree', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toStartWith('OfflineAgency\LaravelMapserver\Http\\');
})->with([
    ...HTTP_REQUEST_CLASSES,
    ...HTTP_RESOURCE_CLASSES,
    ...HTTP_CONTROLLER_CLASSES,
]);
