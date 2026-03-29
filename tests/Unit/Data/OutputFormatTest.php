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
