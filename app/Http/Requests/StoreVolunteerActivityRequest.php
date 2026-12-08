<?php

namespace App\Http\Requests;

use App\Models\VolunteerActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVolunteerActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', VolunteerActivity::class) === true;
    }

    public function rules(): array
    {
        return [
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:40', 'max:12000'],
            'category' => ['required', 'string', Rule::in(VolunteerActivity::CATEGORIES)],
            'location' => ['required', 'string', 'max:180'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'required_skills' => ['nullable', 'string', 'max:1500'],
            'participation_requirements' => ['nullable', 'string', 'max:3000'],
            'safety_information' => ['required', 'string', 'min:20', 'max:3000'],
            'minimum_age' => ['nullable', 'integer', 'min:13', 'max:100'],
            'adult_supervision_required' => ['nullable', 'boolean'],
            'volunteer_reward_enabled' => ['nullable', 'boolean'],
            'volunteer_reward_points' => ['nullable', 'required_if:volunteer_reward_enabled,1', 'integer', 'min:1', 'max:1000'],
            'volunteer_reward_description' => ['nullable', 'string', 'max:1000'],
            'volunteer_reward_conditions' => ['nullable', 'string', 'max:1000'],
            'registration_deadline' => ['nullable', 'date', 'before:starts_at'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->user()?->role === 'municipal_admin' || $this->user()?->role === 'municipal_staff') {
                    if ((int) $this->input('municipality_id') !== (int) $this->user()->municipality_id) {
                        $validator->errors()->add('municipality_id', __('together.activities.municipality_scope_error'));
                    }
                }
            },
        ];
    }
}
