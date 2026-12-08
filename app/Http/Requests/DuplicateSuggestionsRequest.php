<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DuplicateSuggestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role !== 'super_admin';
    }

    public function rules(): array
    {
        return [
            'community_category_id' => ['required', 'integer', Rule::exists('community_categories', 'id')->where('is_active', true)],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'title' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'locality_text' => ['nullable', 'string', 'max:160'],
            'street_name' => ['nullable', 'string', 'max:160'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', Rule::requiredIf($this->filled('longitude'))],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', Rule::requiredIf($this->filled('latitude'))],
            'use_ai' => ['required', 'boolean'],
        ];
    }
}
