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

it('includes a Content-Length header matching the byte length', function () {
    $bytes = str_repeat("\x89PNG\r\n\x1a\n", 4);
    $image = new MapImage(
        bytes: $bytes,
        format: OutputFormatType::PNG,
        width: 1,
        height: 1,
        mimeType: 'image/png',
    );

    expect($image->toResponse()->headers->get('Content-Length'))
        ->toBe((string) strlen($bytes));
});

it('encodes binary bytes safely in toBase64', function () {
    $bytes = "\x00\xFF\x10\x20\x80";
    $image = new MapImage(
        bytes: $bytes,
        format: OutputFormatType::PNG,
        width: 1,
        height: 1,
        mimeType: 'image/png',
    );

    expect($image->toBase64())->toBe(base64_encode($bytes))
        ->and(base64_decode($image->toBase64(), true))->toBe($bytes);
});

it('builds a data URI prefixed with the correct mime type', function (OutputFormatType $format, string $mime) {
    $image = new MapImage(
        bytes: 'x',
        format: $format,
        width: 1,
        height: 1,
        mimeType: $mime,
    );

    expect($image->toDataUri())->toStartWith("data:{$mime};base64,");
})->with([
    [OutputFormatType::PNG, 'image/png'],
    [OutputFormatType::JPEG, 'image/jpeg'],
    [OutputFormatType::SVG, 'image/svg+xml'],
    [OutputFormatType::PDF, 'application/pdf'],
]);

it('handles empty byte payloads gracefully', function () {
    $image = new MapImage(
        bytes: '',
        format: OutputFormatType::PNG,
        width: 0,
        height: 0,
        mimeType: 'image/png',
    );

    expect($image->toBase64())->toBe('')
        ->and($image->toDataUri())->toBe('data:image/png;base64,')
        ->and($image->toResponse()->headers->get('Content-Length'))->toBe('0');
});

it('preserves width and height regardless of byte content', function (int $width, int $height) {
    $image = new MapImage(
        bytes: 'x',
        format: OutputFormatType::PNG,
        width: $width,
        height: $height,
        mimeType: 'image/png',
    );

    expect($image->width)->toBe($width)
        ->and($image->height)->toBe($height);
})->with([
    [1, 1],
    [256, 256],
    [1024, 768],
    [4096, 4096],
]);

it('toResponse sets a 200 status across every format', function (OutputFormatType $format) {
    $image = new MapImage(
        bytes: 'data',
        format: $format,
        width: 1,
        height: 1,
        mimeType: $format->mimeType(),
    );

    expect($image->toResponse()->getStatusCode())->toBe(200);
})->with(OutputFormatType::cases());

it('data URI base64 portion equals toBase64() output', function () {
    $image = new MapImage(
        bytes: 'hello-world',
        format: OutputFormatType::PNG,
        width: 1,
        height: 1,
        mimeType: 'image/png',
    );

    $expectedSuffix = ';base64,'.$image->toBase64();
    expect($image->toDataUri())->toEndWith($expectedSuffix);
});

it('class is final and readonly', function () {
    $reflection = new ReflectionClass(MapImage::class);
    expect($reflection->isFinal())->toBeTrue()
        ->and($reflection->isReadOnly())->toBeTrue();
});
