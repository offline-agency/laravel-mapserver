<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

it('has the correct number of cases', function () {
    expect(OutputFormatType::cases())->toHaveCount(8);
});

it('can be created from string value', function (string $value, OutputFormatType $expected) {
    expect(OutputFormatType::from($value))->toBe($expected);
})->with([
    ['png', OutputFormatType::PNG],
    ['png8', OutputFormatType::PNG8],
    ['jpeg', OutputFormatType::JPEG],
    ['gif', OutputFormatType::GIF],
    ['svg', OutputFormatType::SVG],
    ['pdf', OutputFormatType::PDF],
    ['kml', OutputFormatType::KML],
    ['mvt', OutputFormatType::MVT],
]);

it('returns correct mime type', function (OutputFormatType $format, string $expected) {
    expect($format->mimeType())->toBe($expected);
})->with([
    [OutputFormatType::PNG, 'image/png'],
    [OutputFormatType::PNG8, 'image/png'],
    [OutputFormatType::JPEG, 'image/jpeg'],
    [OutputFormatType::GIF, 'image/gif'],
    [OutputFormatType::SVG, 'image/svg+xml'],
    [OutputFormatType::PDF, 'application/pdf'],
    [OutputFormatType::KML, 'application/vnd.google-earth.kml+xml'],
    [OutputFormatType::MVT, 'application/vnd.mapbox-vector-tile'],
]);

it('returns correct file extension', function (OutputFormatType $format, string $expected) {
    expect($format->extension())->toBe($expected);
})->with([
    [OutputFormatType::PNG, 'png'],
    [OutputFormatType::JPEG, 'jpg'],
    [OutputFormatType::GIF, 'gif'],
    [OutputFormatType::SVG, 'svg'],
    [OutputFormatType::PDF, 'pdf'],
    [OutputFormatType::KML, 'kml'],
    [OutputFormatType::MVT, 'mvt'],
]);

it('PNG8 reports png as its extension', function () {
    expect(OutputFormatType::PNG8->extension())->toBe('png');
});

it('tryFrom returns null for unsupported format strings', function () {
    expect(OutputFormatType::tryFrom('bmp'))->toBeNull()
        ->and(OutputFormatType::tryFrom(''))->toBeNull();
});

it('every case has a non-empty mime type and extension', function (OutputFormatType $format) {
    expect($format->mimeType())->not->toBe('')
        ->and($format->extension())->not->toBe('');
})->with(OutputFormatType::cases());

it('PNG and PNG8 share the same mime type', function () {
    expect(OutputFormatType::PNG->mimeType())->toBe(OutputFormatType::PNG8->mimeType());
});

it('mime types follow a type/subtype pattern', function (OutputFormatType $format) {
    expect($format->mimeType())->toMatch('#^[a-z]+/[a-z0-9.+-]+$#i');
})->with(OutputFormatType::cases());

it('extensions are short alphanumeric strings', function (OutputFormatType $format) {
    expect($format->extension())->toMatch('/^[a-z0-9]{2,8}$/');
})->with(OutputFormatType::cases());

it('every backing value is a lowercase alpha-numeric string', function (OutputFormatType $format) {
    expect($format->value)->toMatch('/^[a-z0-9]+$/');
})->with(OutputFormatType::cases());
