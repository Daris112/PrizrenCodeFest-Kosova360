<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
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
