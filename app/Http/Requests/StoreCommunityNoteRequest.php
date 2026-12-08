<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommunityNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof PoliceReport
            && $this->user()?->can('manageCommunity', $report) === true;
    }

    public function rules(): array
    {
        return ['description' => ['required', 'string', 'min:3', 'max:5000']];
    }
}
