<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePoliceReportActionStatusRequest;
use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Models\PoliceReportActionHistory;
use App\Models\User;
use App\Services\PoliceReportActionWorkflow;
use App\Support\PoliceReportActionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PoliceTicketController extends Controller
{
    public function index(Request $request, PoliceReportActionCatalog $catalog): View
    {
        Gate::authorize('viewAny', PoliceReportAction::class);
        abort_unless($catalog->isSchemaReady(), 503, __('police.actions.setup_pending'));

        $filters = $request->validate([
            'ticket_reference' => ['nullable', 'string', 'max:40'],
            'report_reference' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', Rule::in(PoliceReport::CATEGORIES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in([
                PoliceReportActionCatalog::DELIVERY_STATUS_NOT_SENT,
                PoliceReportActionCatalog::DELIVERY_STATUS_SENT_TO_ADDRESS,
            ])],
        ]);

        $municipality = $request->user()->municipality;
        abort_if($municipality === null, 403);

        $tickets = PoliceReportAction::query()
            ->whereIn('type', $catalog->ticketTypes())
            ->whereHas('report', function (Builder $query) use ($municipality): void {
                $query->forMunicipality($municipality)
                    ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
                    ->where('status', '!=', PoliceReport::STATUS_INVALID);
            })
            ->when(
                filled($filters['ticket_reference'] ?? null),
                fn (Builder $query): Builder => $query->where('reference', 'like', '%'.$filters['ticket_reference'].'%'),
            )
            ->when(
                filled($filters['report_reference'] ?? null),
                fn (Builder $query): Builder => $query->whereHas(
                    'report',
                    fn (Builder $reportQuery): Builder => $reportQuery->where('reference', 'like', '%'.$filters['report_reference'].'%'),
                ),
            )
            ->when(
                filled($filters['category'] ?? null),
                fn (Builder $query): Builder => $query->where('report_category', $filters['category']),
            )
            ->when(
                filled($filters['from'] ?? null),
                fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $filters['from']),
            )
            ->when(
                filled($filters['to'] ?? null),
                fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $filters['to']),
            )
            ->when(
                filled($filters['status'] ?? null),
                function (Builder $query) use ($filters): void {
                    if ($filters['status'] === PoliceReportActionCatalog::DELIVERY_STATUS_NOT_SENT) {
                        $query->where('status', '!=', PoliceReportActionCatalog::DELIVERY_STATUS_SENT_TO_ADDRESS);

                        return;
                    }

                    $query->where('status', PoliceReportActionCatalog::DELIVERY_STATUS_SENT_TO_ADDRESS);
                },
            )
            ->with(['report', 'creator'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('police.tickets.index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'categories' => PoliceReport::CATEGORIES,
            'catalog' => $catalog,
        ]);
    }

    public function show(PoliceReportAction $action, PoliceReportActionCatalog $catalog): View
    {
        abort_unless($catalog->isSchemaReady(), 503, __('police.actions.setup_pending'));
        Gate::authorize('view', $action);
        $action->load(['report', 'creator', 'histories.changedBy']);

        return view('police.tickets.show', [
            'ticket' => $action,
            'catalog' => $catalog,
            'deliveryStatus' => $catalog->deliveryStatus($action->type, $action->status),
            'sentHistory' => $action->histories->first(
                fn (PoliceReportActionHistory $history): bool => $history->new_status === PoliceReportActionCatalog::DELIVERY_STATUS_SENT_TO_ADDRESS,
            ),
        ]);
    }

    public function updateStatus(
        UpdatePoliceReportActionStatusRequest $request,
        PoliceReportAction $action,
        PoliceReportActionWorkflow $workflow,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $report = $action->report;
        abort_unless($report instanceof PoliceReport, 404);

        $workflow->updateStatus(
            $actor,
            $report,
            $action,
            $request->validated(),
        );

        return redirect()->route('police.admin.tickets.show', $action)
            ->with('success', __('police.actions.messages.status_updated'));
    }
}
