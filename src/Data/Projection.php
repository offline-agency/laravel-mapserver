<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

final readonly class Projection
{
    public function __construct(
        public string $definition,
    ) {}

    #[\NoDiscard]
    public function isGeographic(): bool
    {
        return str_starts_with($this->definition, 'EPSG:43')
            || str_contains($this->definition, '+proj=longlat');
    }

    #[\NoDiscard]
    public function toMapScriptString(): string
    {
        if (str_starts_with($this->definition, 'EPSG:')) {
            return "init=epsg:{$this->epsgCode()}";
        }

        return $this->definition;
    }

    private function epsgCode(): string
    {
        return substr($this->definition, 5);
    }
}
