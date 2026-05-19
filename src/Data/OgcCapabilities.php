<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Enums\OgcService;

final readonly class OgcCapabilities
{
    public function __construct(
        public OgcService $service,
        public string $version,
        public string $xml,
    ) {}

    #[\NoDiscard]
    public function toResponse(): Response
    {
        return new Response($this->xml, 200, [
            'Content-Type' => 'application/xml',
        ]);
    }
}
