<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum OutputFormatType: string
{
    case PNG = 'png';
    case PNG8 = 'png8';
    case JPEG = 'jpeg';
    case GIF = 'gif';
    case SVG = 'svg';
    case PDF = 'pdf';
    case KML = 'kml';
    case MVT = 'mvt';

    #[\NoDiscard]
    public function mimeType(): string
    {
        return match ($this) {
            self::PNG, self::PNG8 => 'image/png',
            self::JPEG => 'image/jpeg',
            self::GIF => 'image/gif',
            self::SVG => 'image/svg+xml',
            self::PDF => 'application/pdf',
            self::KML => 'application/vnd.google-earth.kml+xml',
            self::MVT => 'application/vnd.mapbox-vector-tile',
        };
    }

    #[\NoDiscard]
    public function extension(): string
    {
        return match ($this) {
            self::PNG, self::PNG8 => 'png',
            self::JPEG => 'jpg',
            self::GIF => 'gif',
            self::SVG => 'svg',
            self::PDF => 'pdf',
            self::KML => 'kml',
            self::MVT => 'mvt',
        };
    }
}
