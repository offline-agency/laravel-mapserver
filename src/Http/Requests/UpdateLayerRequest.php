<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateLayerRequest extends FormRequest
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
            'status' => ['sometimes', 'string', 'in:on,off'],
            'filter' => ['sometimes', 'string'],
            'data' => ['sometimes', 'string'],
        ];
    }
}
