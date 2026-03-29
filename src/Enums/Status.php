<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum Status: string
{
    case On = 'on';
    case Off = 'off';
    case Default = 'default';

    #[\NoDiscard]
    public function toMapScript(): int
    {
        return match ($this) {
            self::On => 1,
            self::Off => 0,
            self::Default => 2,
        };
    }

    public static function fromMapScript(int $value): self
    {
        return match ($value) {
            1 => self::On,
            0 => self::Off,
            2 => self::Default,
            default => throw new \ValueError("Unknown MapScript status: {$value}"),
        };
    }
}
