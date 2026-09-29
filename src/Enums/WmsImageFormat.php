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
     * Legacy Author e_outputformat ids (partial): 1 = PNG, 2 = PNG8, 3 = JPEG, 4 = GIF,
     * 7 = "AGG Q" (quantized 8-bit PNG), 9 = "AGG PNG" (same quantized intent).
     * Unknown IDs default to PNG.
     */
    public static function fromLegacyId(int $id): self
    {
        return match ($id) {
            2, 7, 9 => self::Png8,
            3 => self::Jpeg,
            4 => self::Gif,
            default => self::Png,
        };
    }
}
