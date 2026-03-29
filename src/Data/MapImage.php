<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

final readonly class MapImage
{
    public function __construct(
        public string $bytes,
        public OutputFormatType $format,
        public int $width,
        public int $height,
        public string $mimeType,
    ) {}

    #[\NoDiscard]
    public function toResponse(): Response
    {
        return new Response($this->bytes, 200, [
            'Content-Type' => $this->mimeType,
            'Content-Length' => (string) strlen($this->bytes),
        ]);
    }

    #[\NoDiscard]
    public function toBase64(): string
    {
        return base64_encode($this->bytes);
    }

    #[\NoDiscard]
    public function toDataUri(): string
    {
        return "data:{$this->mimeType};base64,{$this->toBase64()}";
    }
}
