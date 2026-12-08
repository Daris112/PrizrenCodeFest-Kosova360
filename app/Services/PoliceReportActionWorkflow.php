<?php

namespace App\Services;

use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Models\User;
use App\Notifications\PoliceReportActionNotification;
use App\Support\PoliceReportActionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PoliceReportActionWorkflow
{
    public function __construct(private readonly PoliceReportActionCatalog $catalog) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(User $actor, PoliceReport $report, array $data): PoliceReportAction
    {
        return DB::transaction(function () use ($actor, $report, $data): PoliceReportAction {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('createEnforcementAction', $lockedReport);

            $existing = PoliceReportAction::query()
                ->where('submission_key', $data['submission_key'])
                ->first();
            if ($existing !== null) {
                if ((int) $existing->police_report_id !== (int) $lockedReport->id
                    || $existing->type !== $data['action_type']) {
                    throw ValidationException::withMessages([
                        'submission_key' => __('police.actions.validation.submission_key_invalid'),
                    ]);
                }

                return $existing;
            }

            $type = (string) $data['action_type'];
            if (! in_array($type, $this->catalog->selectionFor($lockedReport)['available'], true)) {
                throw ValidationException::withMessages([
                    'action_type' => __('police.actions.validation.action_not_available'),
                ]);
            }

            if ($this->catalog->isTicketType($type)
                && $lockedReport->actions()->whereIn('type', $this->catalog->ticketTypes())->exists()) {
                throw ValidationException::withMessages([
                    'action_type' => __('police.actions.validation.ticket_already_recorded'),
                ]);
            }

            $action = $lockedReport->actions()->create([
                'reference' => 'DEMO-'.Str::upper((string) Str::ulid()),
                'submission_key' => $data['submission_key'],
                'ticket_key' => $this->catalog->isTicketType($type) ? (string) $lockedReport->id : null,
                'municipality_id' => $lockedReport->municipality_id,
                'created_by_user_id' => $actor->id,
                'type' => $type,
                'status' => $this->catalog->initialStatus($type),
                'report_category' => $lockedReport->category,
                'report_subcategory' => $lockedReport->subcategory,
                'incident_date' => $lockedReport->incident_date,
                'incident_time' => $lockedReport->incident_time,
                'incident_location' => $lockedReport->location_description,
                'municipality' => $lockedReport->municipality,
                'vehicle_registration' => $type === 'traffic_ticket' ? $data['vehicle_registration'] : null,
                'recipient_name' => $type === 'address_notice' ? $data['recipient_name'] : null,
                'recipient_address' => match ($type) {
                    'traffic_ticket' => implode(', ', array_filter([
                        trim($data['delivery_street']).' '.trim($data['delivery_building_number']),
                        trim($data['delivery_municipality']),
                        trim((string) ($data['delivery_additional_details'] ?? '')),
                    ], static fn (string $part): bool => $part !== '')),
                    'address_notice' => $data['recipient_address'],
                    default => null,
                },
                'fine_amount' => $type === 'traffic_ticket' ? $data['fine_amount'] : null,
                'rationale' => $data['rationale'],
                'internal_note' => $data['internal_note'] ?? null,
            ]);

            $evidenceIds = array_map('intval', $data['evidence_attachment_ids'] ?? []);
            if ($evidenceIds !== []) {
                $action->evidence()->sync($evidenceIds);
            }

            $action->histories()->create([
                'previous_status' => null,
                'new_status' => $action->status,
                'changed_by_user_id' => $actor->id,
                'changed_at' => now(),
            ]);

            $lockedReport->user?->notify(new PoliceReportActionNotification($lockedReport, $action, false));

            return $action;
        });
    }

    /**
     * @param  array{status: string, explanation?: string|null}  $data
     */
    public function updateStatus(
        User $actor,
        PoliceReport $report,
        PoliceReportAction $action,
        array $data,
    ): PoliceReportAction {
        return DB::transaction(function () use ($actor, $report, $action, $data): PoliceReportAction {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('manageEnforcementActions', $lockedReport);

            $lockedAction = $lockedReport->actions()->lockForUpdate()->findOrFail($action->id);
            $nextStatuses = $this->catalog->nextStatuses($lockedAction->type, $lockedAction->status);

            if (! in_array($data['status'], $nextStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => __('police.actions.validation.invalid_transition'),
                ]);
            }

            if ($this->catalog->isTicketType($lockedAction->type)
                && $data['status'] === PoliceReportActionCatalog::DELIVERY_STATUS_SENT_TO_ADDRESS
                && blank($lockedAction->recipient_address)) {
                throw ValidationException::withMessages([
                    'status' => __('police.actions.validation.delivery_address_required'),
                ]);
            }

            $previousStatus = $this->catalog->deliveryStatus($lockedAction->type, $lockedAction->status);
            $lockedAction->update(['status' => $data['status']]);
            $lockedAction->histories()->create([
                'previous_status' => $previousStatus,
                'new_status' => $data['status'],
                'changed_by_user_id' => $actor->id,
                'explanation' => $data['explanation'] ?? null,
                'changed_at' => now(),
            ]);

            $lockedReport->user?->notify(new PoliceReportActionNotification($lockedReport, $lockedAction, true));

            return $lockedAction;
        });
    }
}
