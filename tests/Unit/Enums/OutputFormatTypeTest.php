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
