<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Support\PoliceReportActionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePoliceReportActionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');
        $action = $this->route('action');

        if (! $action instanceof PoliceReportAction) {
            return false;
        }

        if (! $report instanceof PoliceReport) {
            if (! app(PoliceReportActionCatalog::class)->isTicketType($action->type)) {
                return false;
            }

            $report = $action->report;
        }

        if (! ($report instanceof PoliceReport
            && (int) $action->police_report_id === (int) $report->id
            && ($this->user()?->can('manageEnforcementActions', $report) ?? false))) {
            return false;
        }

        abort_unless(app(PoliceReportActionCatalog::class)->isSchemaReady(), 503, __('police.actions.setup_pending'));

        return true;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $action = $this->route('action');
        $nextStatuses = $action instanceof PoliceReportAction
            ? app(PoliceReportActionCatalog::class)->nextStatuses($action->type, $action->status)
            : [];

        return [
            'status' => ['required', 'string', Rule::in($nextStatuses)],
            'explanation' => ['nullable', 'string', 'max:1000'],
            'confirm_sent' => ['exclude_unless:status,sent_to_address', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => __('police.actions.validation.status_required'),
            'status.in' => __('police.actions.validation.invalid_transition'),
            'explanation.max' => __('police.actions.validation.explanation_max'),
            'confirm_sent.accepted' => __('police.actions.validation.confirm_sent_required'),
        ];
    }
}
