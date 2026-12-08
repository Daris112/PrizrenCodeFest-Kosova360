<?php

namespace App\Http\Requests;

use App\Models\VolunteerActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCommunityCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['volunteer_organizer', 'municipal_staff', 'municipal_admin', 'super_admin'], true)
            && (! in_array($this->user()?->role, ['municipal_staff', 'municipal_admin'], true)
                || $this->user()?->municipality_id !== null);
    }

    public function rules(): array
    {
        return [
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:40', 'max:10000'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'activity_ids' => ['nullable', 'array', 'max:20'],
            'activity_ids.*' => ['integer', 'distinct', Rule::exists('volunteer_activities', 'id')->where('status', 'published')],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if (in_array($user?->role, ['municipal_staff', 'municipal_admin'], true)
                    && (int) $this->input('municipality_id') !== (int) $user->municipality_id) {
                    $validator->errors()->add('municipality_id', __('together.activities.municipality_scope_error'));
                }

                if ($user?->role !== 'super_admin' && $user?->role !== 'municipal_admin') {
                    $unauthorized = VolunteerActivity::query()
                        ->whereIn('id', $this->input('activity_ids', []))
                        ->where('organizer_user_id', '!=', $user?->id)
                        ->exists();
                    if ($unauthorized) {
                        $validator->errors()->add('activity_ids', __('together.campaigns.activities_scope_error'));
                    }
                }

                $municipalityId = in_array($user?->role, ['municipal_staff', 'municipal_admin'], true)
                    ? $user->municipality_id
                    : $this->input('municipality_id');
                if ($municipalityId !== null) {
                    $hasMismatchedActivity = VolunteerActivity::query()
                        ->whereIn('id', $this->input('activity_ids', []))
                        ->whereNotNull('municipality_id')
                        ->where('municipality_id', '!=', $municipalityId)
                        ->exists();
                    if ($hasMismatchedActivity) {
                        $validator->errors()->add('activity_ids', __('together.campaigns.activities_municipality_error'));
                    }
                }
            },
        ];
    }
}
