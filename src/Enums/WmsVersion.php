<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum WmsVersion: string
{
    case V111 = '1.1.1';
    case V130 = '1.3.0';

    /**
     * Resolve a WMS version from a legacy integer ID.
     * Legacy values: 1 = 1.1.1, 2 = 1.3.0. Unknown IDs default to 1.3.0.
     */
    public static function fromLegacyId(int $id): self
    {
        return match ($id) {
            1 => self::V111,
            default => self::V130,
        };
    }
}
