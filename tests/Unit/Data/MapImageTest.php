<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

it('can be constructed', function () {
    $image = new MapImage(
        bytes: 'fake-png-data',
        format: OutputFormatType::PNG,
        width: 800,
        height: 600,
        mimeType: 'image/png',
    );

    expect($image->bytes)->toBe('fake-png-data')
        ->and($image->format)->toBe(OutputFormatType::PNG)
        ->and($image->width)->toBe(800)
        ->and($image->height)->toBe(600)
        ->and($image->mimeType)->toBe('image/png');
});

it('converts to base64', function () {
    $image = new MapImage(
        bytes: 'hello',
        format: OutputFormatType::PNG,
        width: 1,
        height: 1,
        mimeType: 'image/png',
    );

    expect($image->toBase64())->toBe(base64_encode('hello'));
});

it('converts to data uri', function () {
    $image = new MapImage(
        bytes: 'hello',
        format: OutputFormatType::PNG,
        width: 1,
        height: 1,
        mimeType: 'image/png',
    );

    expect($image->toDataUri())->toBe('data:image/png;base64,'.base64_encode('hello'));
});

it('converts to http response', function () {
    $image = new MapImage(
        bytes: 'image-data',
        format: OutputFormatType::JPEG,
        width: 640,
        height: 480,
        mimeType: 'image/jpeg',
    );

    $response = $image->toResponse();

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toBe('image-data')
        ->and($response->headers->get('Content-Type'))->toBe('image/jpeg');
});
