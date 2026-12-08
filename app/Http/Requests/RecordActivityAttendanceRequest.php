<?php

namespace App\Http\Requests;

use App\Models\VolunteerActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordActivityAttendanceRequest extends FormRequest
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
            'attendance' => ['required', 'array'],
            'attendance.*.registration_id' => [
                'required',
                'integer',
                Rule::exists('volunteer_registrations', 'id')
                    ->where('volunteer_activity_id', $this->route('activity')?->id)
                    ->where('status', 'registered'),
            ],
            'attendance.*.attended' => ['required', 'boolean'],
            'attendance.*.verified_minutes' => ['nullable', 'integer', 'min:1', 'max:1440', 'required_if:attendance.*.attended,1'],
        ];
    }
}
