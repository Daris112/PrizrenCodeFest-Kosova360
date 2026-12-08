<?php

namespace App\Services;

use App\Models\CommunityDuplicateAudit;
use App\Models\CommunityDuplicateMatch;
use App\Models\CommunityIssueGroup;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommunityDuplicateGroupingService
{
    public function __construct(private ReportSimilarityScoringService $scoring, private CivicRewardsService $civicRewards) {}

    public function review(CommunityDuplicateMatch $match, User $reviewer, string $decision, ?string $reason, ?string $groupTitle, ?PoliceReport $subjectReport = null): ?PoliceReportUpdate
    {
        return DB::transaction(function () use ($match, $reviewer, $decision, $reason, $groupTitle, $subjectReport): ?PoliceReportUpdate {
            $lockedMatch = CommunityDuplicateMatch::query()->lockForUpdate()->findOrFail($match->id);
            $reports = PoliceReport::query()->whereIn('id', [$lockedMatch->report_id, $lockedMatch->candidate_report_id])
                ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->notInvalidated()->lockForUpdate()->get()->keyBy('id');
            if ($reports->count() !== 2 || $reports->contains(fn (PoliceReport $report): bool => $report->municipality_id !== $reviewer->municipality_id)
                || $lockedMatch->municipality_id !== $reviewer->municipality_id) {
                abort(404);
            }
            $primary = $reports->get($lockedMatch->report_id);
            $candidate = $reports->get($lockedMatch->candidate_report_id);
            $before = ['review_status' => $lockedMatch->review_status, 'group_id' => $lockedMatch->group_id];
            $group = null;
            $statusUpdate = null;
            if ($decision === 'confirmed') {
                $group = $this->groupFor($primary, $candidate, $reviewer, $groupTitle);
                foreach ([$primary, $candidate] as $report) {
                    $group->reports()->syncWithoutDetaching([$report->id => ['added_by' => $reviewer->id]]);
                }
            } elseif ($decision === 'already_addressed') {
                if ($subjectReport === null || ! in_array($subjectReport->id, [$primary->id, $candidate->id], true)) {
                    abort(404);
                }

                $reportToResolve = $reports->get($subjectReport->id);
                if ($reportToResolve->status !== PoliceReport::COMMUNITY_STATUS_IN_PROGRESS) {
                    throw ValidationException::withMessages(['decision' => __('community.staff.invalid_transition')]);
                }

                $reportToResolve->update(['status' => PoliceReport::COMMUNITY_STATUS_RESOLVED]);
                $statusUpdate = $reportToResolve->updates()->create([
                    'previous_status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
                    'new_status' => PoliceReport::COMMUNITY_STATUS_RESOLVED,
                    'description' => __('duplicate_intelligence.marked_addressed_update'),
                    'staff_user_id' => $reviewer->id,
                    'is_internal' => false,
                    'action' => 'status',
                ]);
            }
            $lockedMatch->update([
                'review_status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_reason' => $reason,
                'group_id' => $decision === 'confirmed' ? $group?->id : $lockedMatch->group_id,
            ]);
            CommunityDuplicateAudit::query()->create([
                'municipality_id' => $lockedMatch->municipality_id,
                'actor_id' => $reviewer->id,
                'group_id' => $group?->id,
                'match_id' => $lockedMatch->id,
                'event_type' => 'match_'.$decision,
                'previous_state' => $before,
                'new_state' => ['review_status' => $decision, 'group_id' => $group?->id],
                'reason' => $reason,
            ]);
            $this->forgetCaches($lockedMatch->municipality_id);
            foreach ([$primary, $candidate] as $report) {
                $report->refresh();
                $this->civicRewards->reconcileCommunityReport($report, $reviewer);
            }

            return $statusUpdate;
        });
    }

    public function updateGroup(CommunityIssueGroup $group, User $actor, array $changes): void
    {
        DB::transaction(function () use ($group, $actor, $changes): void {
            $locked = CommunityIssueGroup::query()->where('municipality_id', $actor->municipality_id)
                ->lockForUpdate()->findOrFail($group->id);
            $before = ['title' => $locked->title, 'status' => $locked->status];
            $locked->update($changes + ['updated_by' => $actor->id]);
            $this->audit($locked, $actor, 'group_updated', $before, ['title' => $locked->title, 'status' => $locked->status]);
            $this->forgetCaches($locked->municipality_id);
        });
    }

    public function addReport(CommunityIssueGroup $group, User $actor, string $reportReference): void
    {
        DB::transaction(function () use ($group, $actor, $reportReference): void {
            $locked = CommunityIssueGroup::query()->where('municipality_id', $actor->municipality_id)
                ->lockForUpdate()->findOrFail($group->id);
            $report = PoliceReport::query()->where('reference', $reportReference)
                ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                ->where('municipality_id', $actor->municipality_id)->with('communityCategory')->firstOrFail();
            $categorySlugs = $this->scoring->relatedCategorySlugs($locked->category?->slug ?? '');
            abort_unless(in_array($report->communityCategory?->slug, $categorySlugs, true), 422);
            $alreadyAdded = DB::table('community_issue_group_reports')->where('police_report_id', $report->id)->exists();
            if ($alreadyAdded) {
                throw ValidationException::withMessages(['report_reference' => __('duplicate_intelligence.already_grouped')]);
            }
            $locked->reports()->attach($report->id, ['added_by' => $actor->id]);
            $locked->update(['updated_by' => $actor->id]);
            $this->audit($locked, $actor, 'report_added', null, ['report_id' => $report->id]);
            $this->forgetCaches($locked->municipality_id);
        });
    }

    public function removeReport(CommunityIssueGroup $group, User $actor, PoliceReport $report, ?string $reason): void
    {
        DB::transaction(function () use ($group, $actor, $report, $reason): void {
            $locked = CommunityIssueGroup::query()->where('municipality_id', $actor->municipality_id)
                ->lockForUpdate()->findOrFail($group->id);
            abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
                && $report->municipality_id === $actor->municipality_id
                && $locked->reports()->whereKey($report->id)->exists(), 404);
            $locked->reports()->detach($report->id);
            $locked->update(['updated_by' => $actor->id]);
            CommunityDuplicateMatch::query()->where('group_id', $locked->id)
                ->where(fn ($query) => $query->where('report_id', $report->id)->orWhere('candidate_report_id', $report->id))
                ->update(['group_id' => null]);
            $this->audit($locked, $actor, 'report_removed', ['report_id' => $report->id], null, $reason);
            $this->forgetCaches($locked->municipality_id);
        });
    }

    private function groupFor(PoliceReport $firstReport, PoliceReport $secondReport, User $reviewer, ?string $title): CommunityIssueGroup
    {
        $relatedSlugs = $this->scoring->relatedCategorySlugs($firstReport->communityCategory?->slug ?? '');
        if (! in_array($secondReport->communityCategory?->slug, $relatedSlugs, true)) {
            throw ValidationException::withMessages(['group_title' => __('duplicate_intelligence.groups_conflict')]);
        }

        $existingIds = DB::table('community_issue_group_reports')->whereIn('police_report_id', [$firstReport->id, $secondReport->id])
            ->pluck('group_id')->unique()->values();
        if ($existingIds->count() > 1) {
            throw ValidationException::withMessages(['group_title' => __('duplicate_intelligence.groups_conflict')]);
        }
        if ($existingIds->isNotEmpty()) {
            return CommunityIssueGroup::query()->where('municipality_id', $reviewer->municipality_id)
                ->findOrFail((int) $existingIds->first());
        }
        if (trim((string) $title) === '') {
            throw ValidationException::withMessages(['group_title' => __('validation.required', ['attribute' => __('duplicate_intelligence.group_title')])]);
        }

        $group = CommunityIssueGroup::query()->create([
            'municipality_id' => $reviewer->municipality_id,
            'community_category_id' => $firstReport->community_category_id,
            'title' => trim($title),
            'locality_text' => $firstReport->locality_text ?: $firstReport->locality?->name ?: $secondReport->locality_text ?: $secondReport->locality?->name,
            'status' => 'active',
            'created_by' => $reviewer->id,
            'updated_by' => $reviewer->id,
        ]);
        $this->audit($group, $reviewer, 'group_created', null, ['title' => $group->title, 'status' => $group->status]);

        return $group;
    }

    private function audit(CommunityIssueGroup $group, User $actor, string $event, ?array $previous, ?array $next, ?string $reason = null): void
    {
        CommunityDuplicateAudit::query()->create([
            'municipality_id' => $group->municipality_id,
            'actor_id' => $actor->id,
            'group_id' => $group->id,
            'event_type' => $event,
            'previous_state' => $previous,
            'new_state' => $next,
            'reason' => $reason,
        ]);
    }

    private function forgetCaches(int $municipalityId): void
    {
        Cache::forget('duplicate-intelligence:municipality:'.$municipalityId);
        Cache::forget('duplicate-intelligence:global');
        Cache::add('analytics:report-version', 1);
        Cache::increment('analytics:report-version');
    }
}
