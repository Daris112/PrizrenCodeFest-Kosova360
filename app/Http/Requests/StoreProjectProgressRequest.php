<?php

namespace App\Http\Requests;

use App\Models\CommunityProjectProposal;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proposal = $this->route('proposal');

        return $proposal instanceof CommunityProjectProposal
            && $this->user()?->can('progress', $proposal) === true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'is_public' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
