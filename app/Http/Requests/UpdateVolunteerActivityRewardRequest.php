<?php

namespace App\Http\Requests;

use App\Models\VolunteerActivity;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVolunteerActivityRewardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity instanceof VolunteerActivity
            && $this->user()?->can('manage', $activity) === true
            && $activity->starts_at->isFuture()
            && in_array($activity->status, ['pending_review', 'published'], true);
    }

    public function rules(): array
    {
        return [
            'volunteer_reward_enabled' => ['required', 'boolean'],
            'volunteer_reward_points' => ['nullable', 'required_if:volunteer_reward_enabled,1', 'integer', 'min:1', 'max:1000'],
            'volunteer_reward_description' => ['nullable', 'string', 'max:1000'],
            'volunteer_reward_conditions' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
