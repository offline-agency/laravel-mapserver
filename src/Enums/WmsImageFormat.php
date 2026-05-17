<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum WmsImageFormat: string
{
    case Png = 'image/png';
    case Png8 = 'image/png8';
    case Jpeg = 'image/jpeg';
    case Gif = 'image/gif';

    /**
     * Resolve a WMS image format from a legacy integer ID.
     * Legacy values: 1 = PNG, 2 = PNG8, 3 = JPEG, 4 = GIF. Unknown IDs default to PNG.
     */
    public static function fromLegacyId(int $id): self
    {
        return match ($id) {
            2 => self::Png8,
            3 => self::Jpeg,
            4 => self::Gif,
            default => self::Png,
        };
    }
}
