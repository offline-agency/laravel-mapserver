<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum WmsVersion: string
{
    case V111 = '1.1.1';
    case V130 = '1.3.0';

    /**
     * Resolve a WMS version from a legacy GisClient/Author e_wmsversion ID:
     * 1 = 1.0.0, 2 = 1.1.0, 3 = 1.1.1, 4 = 1.3.0.
     *
     * The pre-1.3 versions all use SRS and longitude/latitude axis order, and
     * MapServer serves them through 1.1.1, so 1-3 resolve to 1.1.1. Unknown
     * IDs default to 1.3.0.
     */
    public static function fromLegacyId(int $id): self
    {
        return match ($id) {
            1, 2, 3 => self::V111,
            default => self::V130,
        };
    }
}
