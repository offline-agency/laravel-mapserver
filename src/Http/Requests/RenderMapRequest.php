<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RenderMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'width' => ['sometimes', 'integer', 'min:1', 'max:4096'],
            'height' => ['sometimes', 'integer', 'min:1', 'max:4096'],
            'bbox' => ['sometimes', 'string', 'regex:/^-?\d+(\.\d+)?(,-?\d+(\.\d+)?){3}$/'],
            'format' => ['sometimes', 'string', 'in:png,jpeg,svg,geotiff'],
            'srs' => ['sometimes', 'string', 'regex:/^EPSG:\d+$/i'],
            'layers' => ['sometimes', 'string'],
        ];
    }

    /**
     * @return array<int, float>|null
     */
    public function bbox(): ?array
    {
        if (! $this->has('bbox')) {
            return null;
        }

        return array_map(static fn (string $part): float => (float) $part, explode(',', $this->string('bbox')->toString()));
    }

    /**
     * @return list<string>
     */
    public function layerNames(): array
    {
        if (! $this->has('layers')) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->string('layers')->toString()))));
    }
}
