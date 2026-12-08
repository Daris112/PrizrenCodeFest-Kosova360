<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVolunteerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'biography' => ['nullable', 'string', 'max:1200'],
            'interests' => ['nullable', 'array', 'max:8'],
            'interests.*' => ['required', 'string', 'in:environment,community_support,education,youth,awareness,culture,community_event'],
            'is_public' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
