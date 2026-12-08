<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Support\PoliceReportActionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePoliceReportActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        if (! $report instanceof PoliceReport
            || ! ($this->user()?->can('createEnforcementAction', $report) ?? false)) {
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
        $report = $this->route('report');
        $availableActions = $report instanceof PoliceReport
            ? app(PoliceReportActionCatalog::class)->selectionFor($report)['available']
            : [];
        $submissionKey = $this->input('submission_key');

        if ($report instanceof PoliceReport && is_string($submissionKey) && Str::isUuid($submissionKey)) {
            $existingType = PoliceReportAction::query()
                ->where('police_report_id', $report->id)
                ->where('submission_key', $submissionKey)
                ->value('type');

            if (is_string($existingType) && ! in_array($existingType, $availableActions, true)) {
                $availableActions[] = $existingType;
            }
        }

        return [
            'action_type' => ['required', 'string', Rule::in($availableActions)],
            'vehicle_registration' => ['exclude_unless:action_type,traffic_ticket', 'required', 'string', 'max:32'],
            'confirm_vehicle_registration' => ['exclude_unless:action_type,traffic_ticket', 'required', 'accepted'],
            'fine_amount' => ['exclude_unless:action_type,traffic_ticket', 'required', 'numeric', 'gt:0', 'max:10000'],
            'delivery_street' => ['exclude_unless:action_type,traffic_ticket', 'required', 'string', 'min:2', 'max:160'],
            'delivery_building_number' => ['exclude_unless:action_type,traffic_ticket', 'required', 'string', 'max:32'],
            'delivery_municipality' => ['exclude_unless:action_type,traffic_ticket', 'required', 'string', 'min:2', 'max:120'],
            'delivery_additional_details' => ['exclude_unless:action_type,traffic_ticket', 'nullable', 'string', 'max:200'],
            'confirm_delivery_address' => ['exclude_unless:action_type,traffic_ticket', 'required', 'accepted'],
            'recipient_name' => ['exclude_unless:action_type,address_notice', 'required', 'string', 'min:2', 'max:160'],
            'recipient_address' => ['exclude_unless:action_type,address_notice', 'required', 'string', 'min:5', 'max:500'],
            'confirm_recipient_details' => ['exclude_unless:action_type,address_notice', 'required', 'accepted'],
            'rationale' => ['required', 'string', 'min:10', 'max:2000'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
            'evidence_attachment_ids' => ['sometimes', 'array', 'max:10'],
            'evidence_attachment_ids.*' => ['required', 'integer', 'distinct', 'exists:police_report_attachments,id'],
            'submission_key' => ['required', 'uuid'],
            'confirm_demo' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action_type.required' => __('police.actions.validation.action_type_required'),
            'action_type.in' => __('police.actions.validation.action_not_available'),
            'vehicle_registration.required' => __('police.actions.validation.vehicle_registration_required'),
            'confirm_vehicle_registration.required' => __('police.actions.validation.vehicle_registration_confirm'),
            'confirm_vehicle_registration.accepted' => __('police.actions.validation.vehicle_registration_confirm'),
            'fine_amount.required' => __('police.actions.validation.fine_amount_required'),
            'fine_amount.numeric' => __('police.actions.validation.fine_amount_invalid'),
            'fine_amount.gt' => __('police.actions.validation.fine_amount_invalid'),
            'fine_amount.max' => __('police.actions.validation.fine_amount_invalid'),
            'delivery_street.required' => __('police.actions.validation.delivery_street_required'),
            'delivery_street.min' => __('police.actions.validation.delivery_street_required'),
            'delivery_building_number.required' => __('police.actions.validation.delivery_building_number_required'),
            'delivery_municipality.required' => __('police.actions.validation.delivery_municipality_required'),
            'delivery_municipality.min' => __('police.actions.validation.delivery_municipality_required'),
            'delivery_additional_details.max' => __('police.actions.validation.delivery_details_max'),
            'confirm_delivery_address.required' => __('police.actions.validation.delivery_address_confirm'),
            'confirm_delivery_address.accepted' => __('police.actions.validation.delivery_address_confirm'),
            'recipient_name.required' => __('police.actions.validation.recipient_name_required'),
            'recipient_name.min' => __('police.actions.validation.recipient_name_required'),
            'recipient_address.required' => __('police.actions.validation.recipient_address_required'),
            'recipient_address.min' => __('police.actions.validation.recipient_address_required'),
            'confirm_recipient_details.required' => __('police.actions.validation.recipient_confirm_required'),
            'confirm_recipient_details.accepted' => __('police.actions.validation.recipient_confirm_required'),
            'rationale.required' => __('police.actions.validation.rationale_required'),
            'rationale.min' => __('police.actions.validation.rationale_min'),
            'evidence_attachment_ids.array' => __('police.actions.validation.evidence_invalid'),
            'evidence_attachment_ids.max' => __('police.actions.validation.evidence_max'),
            'evidence_attachment_ids.*.exists' => __('police.actions.validation.evidence_invalid'),
            'submission_key.required' => __('police.actions.validation.submission_key_invalid'),
            'submission_key.uuid' => __('police.actions.validation.submission_key_invalid'),
            'confirm_demo.accepted' => __('police.actions.validation.confirm_demo_required'),
            'internal_note.max' => __('police.actions.validation.internal_note_max'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $report = $this->route('report');
            $catalog = app(PoliceReportActionCatalog::class);
            $actionType = (string) $this->input('action_type');
            $submissionKey = (string) $this->input('submission_key');

            if ($report instanceof PoliceReport
                && $catalog->isTicketType($actionType)
                && $report->actions()->whereIn('type', $catalog->ticketTypes())
                    ->where('submission_key', '!=', $submissionKey)->exists()) {
                $validator->errors()->add('action_type', __('police.actions.validation.ticket_already_recorded'));
            }

            if ($report instanceof PoliceReport) {
                $attachmentIds = array_map('intval', (array) $this->input('evidence_attachment_ids', []));
                $uniqueAttachmentIds = array_unique($attachmentIds);

                if ($uniqueAttachmentIds !== []
                    && $report->attachments()->whereIn('id', $uniqueAttachmentIds)->count() !== count($uniqueAttachmentIds)) {
                    $validator->errors()->add('evidence_attachment_ids', __('police.actions.validation.evidence_must_belong_to_report'));
                }
            }
        });
    }
}
