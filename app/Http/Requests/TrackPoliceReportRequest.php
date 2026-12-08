<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrackPoliceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:24', 'regex:/^PC-\d{4}-[A-Z0-9]{12}$/i'],
            'tracking_code' => ['required', 'string', 'min:8', 'max:32'],
        ];
    }
}
