<?php

namespace App\Services;

use App\Models\ActivityAttendance;
use App\Models\CivicReward;
use App\Models\CivicRewardLevel;
use App\Models\CivicRewardRedemption;
use App\Models\CivicRewardTransaction;
use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CivicRewardsService
{
    /**
     * @return array{balance:int, level:mixed, nextLevel:mixed, levels:Collection, progress:int, pointsToNext:int, stats:array<string, int>, achievements:array<int, array{name:string, icon:string, description:string, requirement:string, earned:bool, progress:int, target:int}>}
     */
    public function impactSummary(User $user): array
    {
        $balance = $this->balance($user);
        $levels = CivicRewardLevel::query()->orderBy('sort_order')->get();
        $level = $levels->filter(fn ($item): bool => $item->minimum_points <= $balance)->last() ?? $levels->first();
        $nextLevel = $levels->first(fn ($item): bool => $item->minimum_points > $balance);
        $progress = $nextLevel && $level
            ? (int) round(100 * ($balance - $level->minimum_points) / max(1, $nextLevel->minimum_points - $level->minimum_points))
            : 100;
        $contributionTypes = [
            'community_report_verified', 'community_issue_resolved', 'volunteer_activity_attended',
            'volunteer_activity_reward', 'environmental_campaign_participation', 'community_project_completed',
            'community_activity_organized',
        ];
        $positiveTransactions = CivicRewardTransaction::query()
            ->where('user_id', $user->id)
            ->where('points', '>', 0)
            ->whereIn('contribution_type', $contributionTypes)
            ->get(['contribution_type', 'source_type', 'source_id', 'points', 'idempotency_reference']);
        $adjustments = CivicRewardTransaction::query()
            ->where('user_id', $user->id)
            ->whereIn('contribution_type', ['contribution_reversal', 'contribution_reinstatement'])
            ->get(['points', 'idempotency_reference']);
        $adjustmentsByReference = [];
        foreach ($adjustments as $adjustment) {
            $parts = explode(':', $adjustment->idempotency_reference);
            $reference = implode(':', array_slice($parts, 1, -1));
            $adjustmentsByReference[$reference] = ($adjustmentsByReference[$reference] ?? 0) + $adjustment->points;
        }
        $netPointsByReference = $positiveTransactions->mapWithKeys(fn (CivicRewardTransaction $transaction): array => [
            $transaction->idempotency_reference => $transaction->points + ($adjustmentsByReference[$transaction->idempotency_reference] ?? 0),
        ]);
        $count = fn (string $type): int => $positiveTransactions
            ->where('contribution_type', $type)
            ->filter(fn (CivicRewardTransaction $transaction): bool => ($netPointsByReference[$transaction->idempotency_reference] ?? 0) > 0)
            ->count();
        $stats = [
            'verified_reports' => $count('community_report_verified'),
            'activities' => $count('volunteer_activity_attended'),
            'resolved' => $count('community_issue_resolved'),
            'campaigns' => $count('environmental_campaign_participation'),
            'projects' => $count('community_project_completed'),
        ];
        $contributionSources = $positiveTransactions
            ->filter(fn (CivicRewardTransaction $transaction): bool => ($netPointsByReference[$transaction->idempotency_reference] ?? 0) > 0)
            ->unique(fn (CivicRewardTransaction $transaction): string => $transaction->source_type.':'.$transaction->source_id)
            ->count();
        $achievements = [
            ['name' => 'First Verified Report', 'icon' => 'file-text', 'description' => 'Your first community report passed municipal verification.', 'requirement' => 'Verify one community report.', 'earned' => $stats['verified_reports'] >= 1, 'progress' => min(1, $stats['verified_reports']), 'target' => 1],
            ['name' => 'Community Helper', 'icon' => 'users', 'description' => 'Contribute five verified community reports.', 'requirement' => 'Verify five community reports.', 'earned' => $stats['verified_reports'] >= 5, 'progress' => min(5, $stats['verified_reports']), 'target' => 5],
            ['name' => 'Volunteer Contributor', 'icon' => 'heart-handshake', 'description' => 'Complete a volunteer activity with verified attendance.', 'requirement' => 'Complete one volunteer activity.', 'earned' => $stats['activities'] >= 1, 'progress' => min(1, $stats['activities']), 'target' => 1],
            ['name' => 'Problem Solver', 'icon' => 'check', 'description' => 'Help resolve a community issue.', 'requirement' => 'Have one community issue marked resolved.', 'earned' => $stats['resolved'] >= 1, 'progress' => min(1, $stats['resolved']), 'target' => 1],
            ['name' => 'Environmental Contributor', 'icon' => 'leaf', 'description' => 'Participate in an approved environmental campaign.', 'requirement' => 'Complete an approved environmental campaign activity.', 'earned' => $stats['campaigns'] >= 1, 'progress' => min(1, $stats['campaigns']), 'target' => 1],
            ['name' => 'Community Champion', 'icon' => 'sparkles', 'description' => 'Reach the configured Community Champion point threshold.', 'requirement' => 'Reach '.((int) ($levels->firstWhere('level_key', 'community_champion')?->minimum_points ?? 300)).' points.', 'earned' => $balance >= (int) ($levels->firstWhere('level_key', 'community_champion')?->minimum_points ?? 300), 'progress' => min((int) ($levels->firstWhere('level_key', 'community_champion')?->minimum_points ?? 300), $balance), 'target' => (int) ($levels->firstWhere('level_key', 'community_champion')?->minimum_points ?? 300)],
        ];

        return [
            'balance' => $balance,
            'level' => $level,
            'nextLevel' => $nextLevel,
            'levels' => $levels,
            'progress' => min(100, max(0, $progress)),
            'pointsToNext' => $nextLevel ? max(0, $nextLevel->minimum_points - $balance) : 0,
            'stats' => [...$stats, 'contributions' => $contributionSources],
            'achievements' => $achievements,
        ];
    }

    public function balance(User $user): int
    {
        return (int) CivicRewardTransaction::query()->where('user_id', $user->id)->sum('points');
    }

    public function award(User $user, string $type, string $sourceType, int $sourceId, string $reason, ?User $actor = null): ?CivicRewardTransaction
    {
        try {
            return DB::transaction(function () use ($user, $type, $sourceType, $sourceId, $reason, $actor): ?CivicRewardTransaction {
                $user = User::query()->lockForUpdate()->findOrFail($user->id);
                $rule = DB::table('civic_reward_point_rules')->where('contribution_type', $type)->first();
                if (! $rule || ! $rule->is_active || (int) $rule->points < 1) {
                    Log::warning('Civic reward award skipped because its point rule is missing, inactive, or zero.', [
                        'user_id' => $user->id,
                        'contribution_type' => $type,
                        'source_type' => $sourceType,
                        'source_id' => $sourceId,
                        'rule_exists' => $rule !== null,
                        'rule_active' => (bool) ($rule->is_active ?? false),
                        'configured_points' => (int) ($rule->points ?? 0),
                    ]);

                    return null;
                }
                $reference = $type.':'.$sourceType.':'.$sourceId;
                if (CivicRewardTransaction::query()->where('idempotency_reference', $reference)->exists()) {
                    return null;
                }

                return CivicRewardTransaction::query()->create([
                    'user_id' => $user->id,
                    'municipality_id' => $user->municipality_id,
                    'points' => (int) $rule->points,
                    'contribution_type' => $type,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'reason' => $reason,
                    'actor_user_id' => $actor?->id,
                    'idempotency_reference' => $reference,
                    'created_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            Log::error('Civic reward award failed; the contribution transaction should roll back.', [
                'user_id' => $user->id,
                'contribution_type' => $type,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }

    public function reconcileCommunityReport(PoliceReport $report, ?User $actor = null): void
    {
        if ($report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY) {
            return;
        }
        $user = $report->user_id ? User::query()->find($report->user_id) : null;
        if (! $user) {
            if (in_array($report->status, [PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED], true)) {
                Log::warning('Resolved community report could not receive Civic Rewards because its reporting user is missing.', [
                    'report_id' => $report->id,
                    'status' => $report->status,
                ]);
            }

            return;
        }

        $hasBlockingDuplicate = $this->hasBlockingDuplicateReview($report);
        $verifiedStatus = in_array($report->status, [PoliceReport::COMMUNITY_STATUS_ASSIGNED, PoliceReport::COMMUNITY_STATUS_SCHEDULED, PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED], true);
        $this->reconcile($user, 'community_report_verified', PoliceReport::class, $report->id, $verifiedStatus && ! $hasBlockingDuplicate, 'Community report verified by municipal review.', $actor);
        $this->reconcileCommunityIssueResolutionForUser($report, $user, ! $hasBlockingDuplicate, $actor);
    }

    public function isEligibleForCommunityIssueResolution(PoliceReport $report): bool
    {
        return $report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
            && $report->user_id !== null
            && User::query()->whereKey($report->user_id)->exists()
            && in_array($report->status, [PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED], true)
            && ! $this->hasBlockingDuplicateReview($report);
    }

    public function reconcileCommunityIssueResolution(PoliceReport $report, ?User $actor = null): void
    {
        if ($report->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY || ! $report->user_id) {
            return;
        }

        $user = User::query()->find($report->user_id);
        if (! $user) {
            return;
        }

        $this->reconcileCommunityIssueResolutionForUser(
            $report,
            $user,
            ! $this->hasBlockingDuplicateReview($report),
            $actor,
        );
    }

    public function awardAttendance(ActivityAttendance $attendance, ?User $actor = null): void
    {
        $attendance->loadMissing('registration.user', 'registration.activity');
        if (! $attendance->is_verified || ! $attendance->attended || ! $attendance->registration?->user || ! $attendance->registration?->activity) {
            return;
        }
        $activity = $attendance->registration->activity;
        if (! $activity->approved_at || ! in_array($activity->status, ['published', 'completed'], true)) {
            return;
        }
        $this->award($attendance->registration->user, 'volunteer_activity_attended', ActivityAttendance::class, $attendance->id, 'Organizer-verified volunteer attendance.', $actor);
        if ($activity->volunteer_reward_enabled && $activity->volunteer_reward_points > 0) {
            $this->awardConfiguredActivityReward($attendance, $activity, $actor);
        }
        $this->awardEnvironmentalCampaigns($attendance, $actor);
    }

    public function awardOrganizer(VolunteerActivity $activity, ?User $actor = null): void
    {
        if ($activity->status === 'completed' && $activity->approved_at && $activity->organizer) {
            $this->award($activity->organizer, 'community_activity_organized', VolunteerActivity::class, $activity->id, 'Approved community activity completed.', $actor);
        }
    }

    public function awardProject(CommunityProjectProposal $project, ?User $actor = null): void
    {
        if ($project->status === 'completed') {
            $this->award($project->proposer, 'community_project_completed', CommunityProjectProposal::class, $project->id, 'Approved community project completed.', $actor);
        }
    }

    public function awardCampaignParticipants(CommunityCampaign $campaign, ?User $actor = null): void
    {
        if ($campaign->status !== 'published' || ! $campaign->approved_at) {
            return;
        }
        $campaign->loadMissing('activities.registrations.attendance', 'activities.registrations.user');
        foreach ($campaign->activities as $activity) {
            if (! $activity->approved_at || ! in_array($activity->status, ['published', 'completed'], true)
                || ! in_array($activity->category, ['environment', 'tree_planting'], true)
                || $activity->starts_at->toDateString() < $campaign->starts_on->toDateString()
                || $activity->starts_at->toDateString() > $campaign->ends_on->toDateString()) {
                continue;
            }
            foreach ($activity->registrations as $registration) {
                $attendance = $registration->attendance;
                if ($attendance?->is_verified && $attendance->attended) {
                    $this->awardCampaignAttendance($campaign, $activity, $attendance, $actor);
                }
            }
        }
    }

    public function requestRedemption(User $user, CivicReward $reward, string $requestKey): CivicRewardRedemption
    {
        return DB::transaction(function () use ($user, $reward, $requestKey): CivicRewardRedemption {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($user->municipality_id === null) {
                throw ValidationException::withMessages(['reward' => __('civic_rewards.errors.municipality_required')]);
            }
            $existing = CivicRewardRedemption::query()->where('request_key', $requestKey)->first();
            if ($existing) {
                abort_unless($existing->user_id === $user->id && $existing->civic_reward_id === $reward->id, 409);

                return $existing;
            }
            $lockedReward = CivicReward::query()->lockForUpdate()->findOrFail($reward->id);
            abort_unless($lockedReward->is_active && ($lockedReward->municipality_id === null || $lockedReward->municipality_id === $user->municipality_id), 404);
            $reserved = CivicRewardRedemption::query()->where('civic_reward_id', $reward->id)->whereIn('status', ['pending', 'approved'])->count();
            if ($lockedReward->quantity_available !== null && $reserved >= $lockedReward->quantity_available) {
                throw ValidationException::withMessages(['reward' => __('civic_rewards.errors.reward_unavailable')]);
            }
            $pending = (int) CivicRewardRedemption::query()->where('user_id', $user->id)->where('status', 'pending')->sum('points_cost');
            if ($this->balance($user) - $pending < $lockedReward->points_required) {
                throw ValidationException::withMessages(['reward' => __('civic_rewards.errors.points_insufficient')]);
            }
            $minimumContributions = (int) ($lockedReward->eligibility_conditions['minimum_verified_contributions'] ?? 0);
            if ($minimumContributions > 0 && CivicRewardTransaction::query()->where('user_id', $user->id)->where('points', '>', 0)->whereIn('contribution_type', [
                'community_report_verified', 'community_issue_resolved', 'volunteer_activity_attended', 'community_project_completed', 'environmental_campaign_participation', 'community_activity_organized',
            ])->count() < $minimumContributions) {
                throw ValidationException::withMessages(['reward' => __('civic_rewards.errors.contributions_insufficient')]);
            }

            return CivicRewardRedemption::query()->create([
                'reference' => (string) Str::uuid(), 'request_key' => $requestKey, 'user_id' => $user->id,
                'municipality_id' => $user->municipality_id, 'civic_reward_id' => $lockedReward->id,
                'points_cost' => $lockedReward->points_required, 'status' => 'pending', 'requested_at' => now(),
            ]);
        });
    }

    public function reviewRedemption(CivicRewardRedemption $redemption, User $actor, string $decision, string $reason): void
    {
        DB::transaction(function () use ($redemption, $actor, $decision, $reason): void {
            $user = User::query()->lockForUpdate()->findOrFail($redemption->user_id);
            $locked = CivicRewardRedemption::query()->lockForUpdate()->findOrFail($redemption->id);
            abort_unless($locked->status === 'pending', 409);
            abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
            abort_unless($actor->role === 'municipal_admin' && $actor->municipality_id !== null && $actor->municipality_id === $locked->municipality_id, 403);
            if ($decision === 'approved') {
                $reference = 'redemption:'.$locked->id.':approved';
                if (! CivicRewardTransaction::query()->where('idempotency_reference', $reference)->exists()) {
                    if ($this->balance($user) < $locked->points_cost) {
                        throw ValidationException::withMessages(['redemption' => __('civic_rewards.errors.balance_insufficient')]);
                    }
                    CivicRewardTransaction::query()->create([
                        'user_id' => $user->id, 'municipality_id' => $locked->municipality_id,
                        'points' => -$locked->points_cost, 'contribution_type' => 'reward_redemption',
                        'source_type' => CivicRewardRedemption::class, 'source_id' => $locked->id,
                        'reason' => $reason, 'actor_user_id' => $actor->id,
                        'idempotency_reference' => $reference, 'created_at' => now(),
                    ]);
                }
            }
            $locked->update(['status' => $decision, 'reviewed_by_user_id' => $actor->id, 'reviewed_at' => now(), 'review_reason' => $reason]);
        });
    }

    public function fulfillRedemption(CivicRewardRedemption $redemption, User $actor): void
    {
        DB::transaction(function () use ($redemption, $actor): void {
            $locked = CivicRewardRedemption::query()->lockForUpdate()->findOrFail($redemption->id);
            abort_unless($actor->role === 'municipal_admin'
                && $actor->municipality_id !== null
                && $actor->municipality_id === $locked->municipality_id, 403);
            abort_unless($locked->status === 'approved', 409);
            $locked->update([
                'status' => 'fulfilled',
                'fulfilled_by_user_id' => $actor->id,
                'fulfilled_at' => now(),
            ]);
        });
    }

    private function hasBlockingDuplicateReview(PoliceReport $report): bool
    {
        return DB::table('community_duplicate_matches')->where(function ($query) use ($report): void {
            $query->where('report_id', $report->id)->orWhere('candidate_report_id', $report->id);
        })->whereIn('review_status', ['pending', 'needs_review', 'confirmed'])->exists();
    }

    private function reconcileCommunityIssueResolutionForUser(PoliceReport $report, User $user, bool $hasNoBlockingDuplicate, ?User $actor): void
    {
        $resolved = in_array($report->status, [PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED], true);
        $eligible = $resolved && $hasNoBlockingDuplicate;

        $this->reconcile($user, 'community_issue_resolved', PoliceReport::class, $report->id, $eligible, 'Community issue marked resolved by municipal staff.', $actor);
    }

    private function reconcile(User $user, string $type, string $sourceType, int $sourceId, bool $eligible, string $reason, ?User $actor): void
    {
        DB::transaction(function () use ($user, $type, $sourceType, $sourceId, $eligible, $reason, $actor): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $reference = $type.':'.$sourceType.':'.$sourceId;
            $transaction = CivicRewardTransaction::query()->where('idempotency_reference', $reference)->first();
            if ($eligible && ! $transaction) {
                $this->award($user, $type, $sourceType, $sourceId, $reason, $actor);

                return;
            }
            if (! $transaction) {
                return;
            }

            $adjustments = CivicRewardTransaction::query()
                ->where('user_id', $user->id)
                ->where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->whereIn('contribution_type', ['contribution_reversal', 'contribution_reinstatement'])
                ->get()
                ->filter(fn (CivicRewardTransaction $entry): bool => str_starts_with($entry->idempotency_reference, 'correction:'.$reference.':')
                    || str_starts_with($entry->idempotency_reference, 'reinstatement:'.$reference.':'));
            $netPoints = $transaction->points + $adjustments->sum('points');

            if (! $eligible && $netPoints > 0) {
                $sequence = $adjustments->where('contribution_type', 'contribution_reversal')->count() + 1;
                CivicRewardTransaction::query()->create([
                    'user_id' => $user->id, 'municipality_id' => $transaction->municipality_id,
                    'points' => -$netPoints, 'contribution_type' => 'contribution_reversal',
                    'source_type' => $sourceType, 'source_id' => $sourceId,
                    'reason' => 'Reversal: contribution no longer meets verified eligibility.',
                    'actor_user_id' => $actor?->id, 'idempotency_reference' => 'correction:'.$reference.':'.$sequence,
                    'created_at' => now(),
                ]);
            } elseif ($eligible && $netPoints < $transaction->points) {
                $sequence = $adjustments->where('contribution_type', 'contribution_reinstatement')->count() + 1;
                CivicRewardTransaction::query()->create([
                    'user_id' => $user->id, 'municipality_id' => $transaction->municipality_id,
                    'points' => $transaction->points - $netPoints, 'contribution_type' => 'contribution_reinstatement',
                    'source_type' => $sourceType, 'source_id' => $sourceId,
                    'reason' => 'Reinstatement: contribution again meets verified eligibility.',
                    'actor_user_id' => $actor?->id, 'idempotency_reference' => 'reinstatement:'.$reference.':'.$sequence,
                    'created_at' => now(),
                ]);
            }
        });
    }

    private function awardEnvironmentalCampaigns(ActivityAttendance $attendance, ?User $actor): void
    {
        $attendance->loadMissing('registration.activity.campaigns');
        foreach ($attendance->registration->activity->campaigns as $campaign) {
            $this->awardCampaignAttendance($campaign, $attendance->registration->activity, $attendance, $actor);
        }
    }

    private function awardConfiguredActivityReward(ActivityAttendance $attendance, VolunteerActivity $activity, ?User $actor): void
    {
        DB::transaction(function () use ($attendance, $activity, $actor): void {
            $user = User::query()->lockForUpdate()->findOrFail($attendance->registration->user_id);
            $reference = 'volunteer_activity_reward:'.ActivityAttendance::class.':'.$attendance->id;
            if (CivicRewardTransaction::query()->where('idempotency_reference', $reference)->exists()) {
                return;
            }

            CivicRewardTransaction::query()->create([
                'user_id' => $user->id,
                'municipality_id' => $user->municipality_id,
                'points' => $activity->volunteer_reward_points,
                'contribution_type' => 'volunteer_activity_reward',
                'source_type' => ActivityAttendance::class,
                'source_id' => $attendance->id,
                'reason' => $activity->volunteer_reward_description ?: 'Activity-specific reward for organizer-verified completion.',
                'actor_user_id' => $actor?->id,
                'idempotency_reference' => $reference,
                'created_at' => now(),
            ]);
        });
    }

    private function awardCampaignAttendance(CommunityCampaign $campaign, VolunteerActivity $activity, ActivityAttendance $attendance, ?User $actor): void
    {
        if ($campaign->status !== 'published' || ! $campaign->approved_at
            || ! $activity->approved_at || ! in_array($activity->status, ['published', 'completed'], true)
            || ! in_array($activity->category, ['environment', 'tree_planting'], true)
            || $activity->starts_at->toDateString() < $campaign->starts_on->toDateString()
            || $activity->starts_at->toDateString() > $campaign->ends_on->toDateString()
            || ! $attendance->is_verified || ! $attendance->attended) {
            return;
        }
        $attendance->loadMissing('registration.user');
        if ($attendance->registration?->user) {
            $this->award($attendance->registration->user, 'environmental_campaign_participation', 'campaign_'.$campaign->id, $attendance->id, 'Verified participation in an approved environmental campaign.', $actor);
        }
    }
}
