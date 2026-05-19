<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\ClassInfo;
use OfflineAgency\LaravelMapserver\Data\FeatureCollection;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Data\OgcCapabilities;
use OfflineAgency\LaravelMapserver\Data\OutputFormat;
use OfflineAgency\LaravelMapserver\Data\Projection;

it('every Data class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with([
    BoundingBox::class,
    ClassInfo::class,
    FeatureCollection::class,
    LayerInfo::class,
    MapImage::class,
    MapInfo::class,
    OgcCapabilities::class,
    OutputFormat::class,
    Projection::class,
]);

it('every Data class is readonly', function (string $class) {
    expect((new ReflectionClass($class))->isReadOnly())->toBeTrue();
})->with([
    BoundingBox::class,
    ClassInfo::class,
    FeatureCollection::class,
    LayerInfo::class,
    MapImage::class,
    MapInfo::class,
    OgcCapabilities::class,
    OutputFormat::class,
    Projection::class,
]);

it('every Data class lives in the Data namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Data');
})->with([
    BoundingBox::class,
    ClassInfo::class,
    FeatureCollection::class,
    LayerInfo::class,
    MapImage::class,
    MapInfo::class,
    OgcCapabilities::class,
    OutputFormat::class,
    Projection::class,
]);
