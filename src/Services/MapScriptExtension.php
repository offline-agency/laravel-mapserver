<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

/**
 * Whether the MapScript extension is available to this process.
 *
 * Resolved from the container, so that the code paths for a missing
 * extension can be exercised in the same test run as the native ones.
 */
final readonly class MapScriptExtension
{
    public function __construct(
        private ?bool $loaded = null,
    ) {}

    public function isLoaded(): bool
    {
        return $this->loaded ?? extension_loaded('mapscript');
    }
}
