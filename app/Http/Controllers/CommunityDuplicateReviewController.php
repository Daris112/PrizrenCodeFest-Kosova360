<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewCommunityDuplicateRequest;
use App\Jobs\TranslateCommunityResponse;
use App\Models\CommunityDuplicateMatch;
use App\Models\PoliceReport;
use App\Notifications\PoliceReportUpdated;
use App\Services\CommunityDuplicateGroupingService;
use App\Services\ReportResponseEmailService;
use App\Support\SupportedLocale;
use Illuminate\Http\RedirectResponse;

class CommunityDuplicateReviewController extends Controller
{
    public function update(
        ReviewCommunityDuplicateRequest $request,
        PoliceReport $report,
        CommunityDuplicateMatch $match,
        CommunityDuplicateGroupingService $grouping,
        ReportResponseEmailService $emails,
    ): RedirectResponse {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);

        $data = $request->validated();
        $statusUpdate = $grouping->review(
            $match,
            $request->user(),
            $data['decision'],
            $data['reason'] ?? null,
            $data['group_title'] ?? null,
            $report,
        );

        if ($statusUpdate !== null) {
            $statusUpdate->load('policeReport.user');
            $statusUpdate->policeReport?->user?->notify(new PoliceReportUpdated(
                $statusUpdate->policeReport,
                PoliceReport::COMMUNITY_STATUS_RESOLVED,
            ));

            $recipientLocale = SupportedLocale::contains($statusUpdate->policeReport?->user?->preferred_locale)
                ? $statusUpdate->policeReport->user->preferred_locale
                : 'en';
            $sourceLocale = SupportedLocale::contains(app()->getLocale()) ? app()->getLocale() : 'en';
            if ($recipientLocale === $sourceLocale) {
                $emails->queueFor($statusUpdate);
            } else {
                TranslateCommunityResponse::dispatch($statusUpdate->id, $sourceLocale)->afterCommit();
            }
        }

        return back()->with('success', __('duplicate_intelligence.review_saved'));
    }
}
