<?php

namespace App\Http\Requests;

use App\Models\VolunteerActivity;
use Illuminate\Foundation\Http\FormRequest;

class StoreActivityUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity instanceof VolunteerActivity
            && $this->user()?->can('manage', $activity) === true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:5', 'max:3000'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }
}
