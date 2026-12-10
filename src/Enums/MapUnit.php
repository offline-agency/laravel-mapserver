<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum MapUnit: string
{
    case Inches = 'inches';
    case Feet = 'feet';
    case Miles = 'miles';
    case Meters = 'meters';
    case Kilometers = 'kilometers';
    case DD = 'dd';
    case Pixels = 'pixels';
    case Percentages = 'percentages';
    case NauticalMiles = 'nauticalmiles';

    #[\NoDiscard]
    public function toMapScript(): int
    {
        return match ($this) {
            self::Inches => 0,
            self::Feet => 1,
            self::Miles => 2,
            self::Meters => 3,
            self::Kilometers => 4,
            self::DD => 5,
            self::Pixels => 6,
            self::Percentages => 7,
            self::NauticalMiles => 8,
        };
    }

    public static function fromMapScript(int $value): self
    {
        return match ($value) {
            0 => self::Inches,
            1 => self::Feet,
            2 => self::Miles,
            3 => self::Meters,
            4 => self::Kilometers,
            5 => self::DD,
            6 => self::Pixels,
            7 => self::Percentages,
            8 => self::NauticalMiles,
            default => throw new \ValueError("Unknown MapScript map unit: {$value}"),
        };
    }
}
