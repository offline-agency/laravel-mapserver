<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum ImageMode: string
{
    case PC256 = 'pc256';
    case RGB = 'rgb';
    case RGBA = 'rgba';
    case Int16 = 'int16';
    case Float32 = 'float32';
    case Byte = 'byte';
    case Feature = 'feature';

    #[\NoDiscard]
    public function toMapScript(): int
    {
        return match ($this) {
            self::PC256 => 0,
            self::RGB => 1,
            self::RGBA => 2,
            self::Int16 => 3,
            self::Float32 => 4,
            self::Byte => 5,
            self::Feature => 6,
        };
    }

    public static function fromMapScript(int $value): self
    {
        return match ($value) {
            0 => self::PC256,
            1 => self::RGB,
            2 => self::RGBA,
            3 => self::Int16,
            4 => self::Float32,
            5 => self::Byte,
            6 => self::Feature,
            default => throw new \ValueError("Unknown MapScript image mode: {$value}"),
        };
    }
}
