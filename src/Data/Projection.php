<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use OfflineAgency\LaravelMapserver\Exceptions\InvalidProjectionException;

final readonly class Projection
{
    public function __construct(
        public string $definition,
    ) {
        if ($definition === '') {
            throw InvalidProjectionException::forDefinition($definition);
        }

        $validPrefixes = ['EPSG:', '+proj=', 'init=', '+init='];
        $isValid = false;
        foreach ($validPrefixes as $prefix) {
            if (str_starts_with($definition, $prefix)) {
                $isValid = true;

                break;
            }
        }

        if (! $isValid) {
            throw InvalidProjectionException::forDefinition($definition);
        }
    }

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
