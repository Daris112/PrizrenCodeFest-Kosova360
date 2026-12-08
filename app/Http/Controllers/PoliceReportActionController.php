<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePoliceReportActionRequest;
use App\Http\Requests\UpdatePoliceReportActionStatusRequest;
use App\Models\PoliceReport;
use App\Models\PoliceReportAction;
use App\Services\PoliceReportActionWorkflow;
use Illuminate\Http\RedirectResponse;

class PoliceReportActionController extends Controller
{
    public function store(
        StorePoliceReportActionRequest $request,
        PoliceReport $report,
        PoliceReportActionWorkflow $workflow,
    ): RedirectResponse {
        $action = $workflow->record($request->user(), $report, $request->validated());

        return redirect()->route('police.reports.show', $report)
            ->with('success', __($action->wasRecentlyCreated ? 'police.actions.messages.recorded' : 'police.actions.messages.already_recorded'));
    }

    public function updateStatus(
        UpdatePoliceReportActionStatusRequest $request,
        PoliceReport $report,
        PoliceReportAction $action,
        PoliceReportActionWorkflow $workflow,
    ): RedirectResponse {
        $workflow->updateStatus($request->user(), $report, $action, $request->validated());

        return redirect()->route('police.reports.show', $report)
            ->with('success', __('police.actions.messages.status_updated'));
    }
}
