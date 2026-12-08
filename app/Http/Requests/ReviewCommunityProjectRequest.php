<?php

namespace App\Http\Requests;

use App\Models\CommunityProjectProposal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewCommunityProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proposal = $this->route('proposal');

        return $proposal instanceof CommunityProjectProposal
            && $this->user()?->can('review', $proposal) === true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(CommunityProjectProposal::STATUSES)],
            'public_message' => ['nullable', 'string', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
