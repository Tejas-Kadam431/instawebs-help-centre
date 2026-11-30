<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TutorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('language'))) {
            $this->merge(['language' => strtolower(trim($this->input('language')))]);
        }
    }

    public function rules(): array
    {
        return [
            'youtube_url' => ['required', 'string', 'max:2048'],
            'feature' => ['required', 'string', 'max:100'],
            'screen_key' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_]*$/D'],
            'platform' => ['required', Rule::in(['web', 'app'])],
            'language' => ['required', 'string', 'regex:/^[a-z]{2,3}(-[a-z0-9]{2,6})?$/D', 'max:10'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'replaces_id' => ['nullable', 'integer', 'exists:tutorials,id'],
        ];
    }
}
