<?php

namespace App\Http\Requests;

use App\Models\CommunityDuplicateMatch;
use App\Models\PoliceReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewCommunityDuplicateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $match = $this->route('match');
        $report = $this->route('report');

        return $match instanceof CommunityDuplicateMatch
            && $report instanceof PoliceReport
            && ($this->user()?->can('review', $match) ?? false)
            && $report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
            && in_array($report->id, [$match->report_id, $match->candidate_report_id], true);
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['confirmed', 'not_duplicate', 'needs_review', 'already_addressed'])],
            'reason' => ['nullable', 'string', 'max:500'],
            'group_title' => [Rule::requiredIf($this->input('decision') === 'confirmed'), 'nullable', 'string', 'max:180'],
        ];
    }
}
