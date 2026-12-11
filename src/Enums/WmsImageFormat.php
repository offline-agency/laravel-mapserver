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
     *
     * Legacy GisClient/Author e_outputformat ids: 1 = "AGG PNG 24 bit",
     * 2 = "AGG PNG" (PC256), 3 = "AGG JPG", 4 = "PNG 8 bit" (PC256),
     * 5 = "PNG 24 bit", 6 = "PNG 32 bit Trasp", 7 = "AGG Q" (quantized 8-bit),
     * 9 = "AGG PNG" (quantized). Palette/quantized formats resolve to PNG8, the
     * JPEG one to JPEG, the others (and unknown IDs) to PNG. MapServer 8 has no
     * GIF output, so no legacy ID maps to GIF.
     */
    public static function fromLegacyId(int $id): self
    {
        return match ($id) {
            2, 4, 7, 9 => self::Png8,
            3 => self::Jpeg,
            default => self::Png,
        };
    }
}
