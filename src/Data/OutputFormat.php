<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use OfflineAgency\LaravelMapserver\Enums\ImageMode;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

final readonly class OutputFormat
{
    public function __construct(
        public OutputFormatType $type,
        public string $mimeType,
        public string $extension,
        public ?ImageMode $imageMode = null,
    ) {}

    public static function fromType(OutputFormatType $type, ?ImageMode $imageMode = null): self
    {
        return new self(
            type: $type,
            mimeType: $type->mimeType(),
            extension: $type->extension(),
            imageMode: $imageMode,
        );
    }
}
