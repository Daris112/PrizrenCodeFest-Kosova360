<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteMunicipalityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'citizen'
            && $this->user()?->municipality_id === null;
    }

    public function rules(): array
    {
        return [
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
        ];
    }

    public function messages(): array
    {
        return [
            'municipality_id.required' => __('police.auth.municipality_required'),
            'municipality_id.integer' => __('police.auth.municipality_invalid'),
            'municipality_id.exists' => __('police.auth.municipality_inactive'),
        ];
    }
}
