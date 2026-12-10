<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;

final class OgcRequestFactory
{
    /**
     * Create an OWSRequest from a Laravel HTTP request.
     *
     * @return \OWSRequest
     */
    #[\NoDiscard]
    public function fromHttpRequest(Request $request): object
    {
        $owsRequest = new \OWSRequest;

        foreach ($request->query() as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $owsRequest->setParameter($key, $value);
            }
        }

        if ($request->isMethod('POST')) {
            $content = $request->getContent();
            if ($content !== '') {
                $owsRequest->postrequest = $content;
                $owsRequest->type = 1; // MS_POST_REQUEST
            }
        }

        return $owsRequest;
    }
}
