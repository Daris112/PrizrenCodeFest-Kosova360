<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use Illuminate\Foundation\Http\FormRequest;

class ApproveCommunityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof PoliceReport
            && in_array($this->user()?->role, ['municipal_admin', 'super_admin'], true)
            && $this->user()?->can('manageCommunity', $report) === true;
    }

    public function rules(): array
    {
        return [
            'public_title' => ['required', 'string', 'max:180'],
            'public_description' => ['required', 'string', 'min:10', 'max:3000'],
            'public_location_description' => ['required', 'string', 'max:160'],
            'is_public' => ['required', 'accepted'],
        ];
    }
}
