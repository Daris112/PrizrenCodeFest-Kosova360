<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use Illuminate\Foundation\Http\FormRequest;

class AssignCommunityReportRequest extends FormRequest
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
            'municipal_department_name' => ['nullable', 'string', 'max:160'],
            'assigned_to_name' => ['nullable', 'string', 'max:160'],
            'referred_institution' => ['nullable', 'string', 'max:160'],
        ];
    }
}
