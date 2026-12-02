<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'positions' => ['present', 'nullable', 'array'],
            'positions.*' => ['array'],
            'positions.*.x' => ['numeric'],
            'positions.*.y' => ['numeric'],
        ];
    }
}
