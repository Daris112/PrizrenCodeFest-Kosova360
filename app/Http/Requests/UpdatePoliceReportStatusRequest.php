<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePoliceReportStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof PoliceReport
            && $this->user()?->can('updatePoliceStatus', $report) === true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(PoliceReport::STATUSES)],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
