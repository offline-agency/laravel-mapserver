<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class WmsRequest extends FormRequest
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
            'SERVICE' => ['required', 'string'],
            'REQUEST' => ['required', 'string'],
            'VERSION' => ['sometimes', 'string'],
        ];
    }
}
