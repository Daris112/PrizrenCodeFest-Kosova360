<?php

namespace App\Http\Requests;

use App\Models\VolunteerActivity;
use Illuminate\Foundation\Http\FormRequest;

class RegisterForActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity instanceof VolunteerActivity
            && $this->user()?->can('register', $activity) === true;
    }

    public function rules(): array
    {
        $activity = $this->route('activity');

        return [
            'safety_acknowledged' => ['accepted'],
            'minimum_age_acknowledged' => $activity?->minimum_age === null
                ? ['sometimes', 'boolean']
                : ['accepted'],
        ];
    }
}
