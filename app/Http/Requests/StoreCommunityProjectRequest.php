<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunityProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role !== 'municipal_staff';
    }

    public function rules(): array
    {
        $municipalityId = $this->user()?->role === 'municipal_admin'
            ? $this->user()->municipality_id
            : $this->input('municipality_id');

        return [
            'municipality_id' => [
                'required',
                'integer',
                Rule::exists('municipalities', 'id')->where('id', $municipalityId),
            ],
            'municipality_locality_id' => [
                'nullable',
                'integer',
                Rule::exists('municipality_localities', 'id')
                    ->where('municipality_id', $municipalityId)
                    ->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:40', 'max:10000'],
            'category' => ['required', 'string', Rule::in(['environment', 'public_space', 'education', 'community_event', 'youth', 'other'])],
            'goals' => ['required', 'string', 'min:20', 'max:4000'],
            'expected_benefits' => ['required', 'string', 'min:20', 'max:4000'],
            'estimated_timeline' => ['required', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
