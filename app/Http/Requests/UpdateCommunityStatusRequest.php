<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommunityStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof PoliceReport
            && $this->user()?->can('manageCommunity', $report) === true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(PoliceReport::COMMUNITY_STATUSES)],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'municipal_department_name' => ['nullable', 'string', 'max:160'],
            'referred_institution' => ['nullable', 'string', 'max:160'],
            'resolution_details' => ['nullable', 'string', 'max:3000', Rule::requiredIf($this->input('status') === PoliceReport::COMMUNITY_STATUS_RESOLVED)],
        ];
    }
}
