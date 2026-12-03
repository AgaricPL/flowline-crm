<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkingCopyRequest extends FormRequest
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
            'base_revision_id' => ['required', 'integer'],
            'content' => ['required_without:document', 'prohibits:document', 'string', 'max:524288'],
            'document' => ['required_without:content', 'prohibits:content', 'array'],
        ];
    }
}
