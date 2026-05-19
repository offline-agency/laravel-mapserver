<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\OutputFormat;
use OfflineAgency\LaravelMapserver\Enums\ImageMode;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

it('can be constructed directly', function () {
    $format = new OutputFormat(
        type: OutputFormatType::PNG,
        mimeType: 'image/png',
        extension: 'png',
        imageMode: ImageMode::RGBA,
    );

    expect($format->type)->toBe(OutputFormatType::PNG)
        ->and($format->mimeType)->toBe('image/png')
        ->and($format->extension)->toBe('png')
        ->and($format->imageMode)->toBe(ImageMode::RGBA);
});

it('can be created from type', function () {
    $format = OutputFormat::fromType(OutputFormatType::JPEG, ImageMode::RGB);

    expect($format->type)->toBe(OutputFormatType::JPEG)
        ->and($format->mimeType)->toBe('image/jpeg')
        ->and($format->extension)->toBe('jpg')
        ->and($format->imageMode)->toBe(ImageMode::RGB);
});

it('can be created from type without image mode', function () {
    $format = OutputFormat::fromType(OutputFormatType::SVG);

    expect($format->type)->toBe(OutputFormatType::SVG)
        ->and($format->mimeType)->toBe('image/svg+xml')
        ->and($format->extension)->toBe('svg')
        ->and($format->imageMode)->toBeNull();
});

it('inherits mime type and extension from the underlying OutputFormatType', function (OutputFormatType $type, string $mime, string $extension) {
    $format = OutputFormat::fromType($type);

    expect($format->mimeType)->toBe($mime)
        ->and($format->extension)->toBe($extension);
})->with([
    [OutputFormatType::PNG, 'image/png', 'png'],
    [OutputFormatType::PNG8, 'image/png', 'png'],
    [OutputFormatType::JPEG, 'image/jpeg', 'jpg'],
    [OutputFormatType::GIF, 'image/gif', 'gif'],
    [OutputFormatType::SVG, 'image/svg+xml', 'svg'],
    [OutputFormatType::PDF, 'application/pdf', 'pdf'],
    [OutputFormatType::KML, 'application/vnd.google-earth.kml+xml', 'kml'],
    [OutputFormatType::MVT, 'application/vnd.mapbox-vector-tile', 'mvt'],
]);

it('preserves a custom image mode through fromType', function () {
    $format = OutputFormat::fromType(OutputFormatType::PNG, ImageMode::Byte);

    expect($format->imageMode)->toBe(ImageMode::Byte);
});

it('class is final and readonly', function () {
    $reflection = new ReflectionClass(OutputFormat::class);
    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->isReadOnly())->toBeTrue();
});

it('exposes the four documented constructor properties', function () {
    $params = (new ReflectionClass(OutputFormat::class))->getConstructor()?->getParameters();

    expect($params)->not->toBeNull()
        ->and(array_map(fn ($p) => $p->getName(), $params))
        ->toBe(['type', 'mimeType', 'extension', 'imageMode']);
});

it('fromType honours every ImageMode argument', function (ImageMode $mode) {
    $format = OutputFormat::fromType(OutputFormatType::PNG, $mode);

    expect($format->imageMode)->toBe($mode);
})->with(ImageMode::cases());

it('directly-constructed instance preserves all fields verbatim', function () {
    $format = new OutputFormat(
        type: OutputFormatType::JPEG,
        mimeType: 'image/jpeg-custom',
        extension: 'jpg',
        imageMode: ImageMode::RGB,
    );

    expect($format->type)->toBe(OutputFormatType::JPEG)
        ->and($format->mimeType)->toBe('image/jpeg-custom')
        ->and($format->extension)->toBe('jpg')
        ->and($format->imageMode)->toBe(ImageMode::RGB);
});
