<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;

final class OgcRequestFactory
{
    /**
     * Create an OWSRequest from a Laravel HTTP request.
     */
    #[\NoDiscard]
    public function fromHttpRequest(Request $request): object
    {
        $owsRequest = new \OWSRequest; // @phpstan-ignore-line

        foreach ($request->query() as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $owsRequest->setParameter($key, $value); // @phpstan-ignore-line
            }
        }

        if ($request->isMethod('POST')) {
            $content = $request->getContent();
            if ($content !== '') {
                $owsRequest->postrequest = $content; // @phpstan-ignore-line
                $owsRequest->type = 1; // MS_POST_REQUEST // @phpstan-ignore-line
            }
        }

        return $owsRequest;
    }
}
