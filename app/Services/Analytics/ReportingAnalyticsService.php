<?php

namespace App\Services\Analytics;

use App\Models\CommunityDuplicateMatch;
use App\Models\CommunityIssueGroup;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Support\SupportedLocale;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportingAnalyticsService
{
    /** @return array<string, mixed> */
    public function municipality(Municipality $municipality, string $from, string $to, string $scope): array
    {
        return Cache::remember($this->key('municipality-'.$municipality->id.'-'.$scope, $from, $to), now()->addSeconds(60), fn (): array => $this->aggregate([$municipality], $from, $to, $scope));
    }

    /** @return array<string, mixed> */
    public function national(string $from, string $to): array
    {
        return Cache::remember($this->key('national-all', $from, $to), now()->addSeconds(60), fn (): array => $this->aggregate(Municipality::query()->active()->orderBy('name_en')->get(), $from, $to, 'all'));
    }

    /** @param iterable<Municipality> $municipalities
     * @return array<string, mixed>
     */
    private function aggregate(iterable $municipalities, string $from, string $to, string $scope): array
    {
        $municipalities = collect($municipalities)->all();
        $municipalityCount = count($municipalities);
        $municipalityIds = array_map(static fn (Municipality $municipality): int => $municipality->id, $municipalities);
        $types = match ($scope) {
            'police' => [PoliceReport::REPORT_TYPE_POLICE],
            'community' => [PoliceReport::REPORT_TYPE_COMMUNITY],
            default => [PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::REPORT_TYPE_POLICE],
        };
        $base = PoliceReport::query()->notInvalidated()->whereIn('report_type', $types);
        $this->scopeMunicipalities($base, $municipalities, 'police_reports');
        $current = (clone $base)->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);
        $all = (clone $base)->getQuery();
        $total = (clone $all)->count();
        $periodTotal = (clone $current)->count();
        $communityTotal = (clone $all)->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->count();
        $policeTotal = in_array(PoliceReport::REPORT_TYPE_POLICE, $types, true) ? (clone $all)->where('report_type', PoliceReport::REPORT_TYPE_POLICE)->count() : null;
        $communityPeriod = (clone $current)->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->count();
        $policePeriod = in_array(PoliceReport::REPORT_TYPE_POLICE, $types, true) ? (clone $current)->where('report_type', PoliceReport::REPORT_TYPE_POLICE)->count() : null;
        $resolvedStatuses = [PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED, PoliceReport::STATUS_CLOSED];
        $completedStatuses = [...$resolvedStatuses, PoliceReport::COMMUNITY_STATUS_REJECTED];
        $pendingStatuses = [PoliceReport::COMMUNITY_STATUS_SUBMITTED, PoliceReport::COMMUNITY_STATUS_RECEIVED, PoliceReport::STATUS_SUBMITTED, PoliceReport::STATUS_RECEIVED];
        $progressStatuses = [PoliceReport::COMMUNITY_STATUS_REVIEW, PoliceReport::COMMUNITY_STATUS_ASSIGNED, PoliceReport::COMMUNITY_STATUS_SCHEDULED, PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::STATUS_UNDER_REVIEW, PoliceReport::STATUS_INFORMATION_REQUESTED, PoliceReport::STATUS_REFERRED];
        $resolved = (clone $all)->whereIn('status', $resolvedStatuses)->count();
        $pending = (clone $all)->whereIn('status', $pendingStatuses)->count();
        $inProgress = (clone $all)->whereIn('status', $progressStatuses)->count();
        $outstanding = (clone $all)->whereNotIn('status', $completedStatuses);
        $pendingAge = [
            'under_7' => (clone $outstanding)->where('created_at', '>=', now()->subDays(7))->count(),
            '7_to_30' => (clone $outstanding)->whereBetween('created_at', [now()->subDays(30), now()->subDays(7)])->count(),
            'over_30' => (clone $outstanding)->where('created_at', '<', now()->subDays(30))->count(),
        ];
        $statusCounts = (clone $all)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->orderBy('status')->get()
            ->map(fn ($row): array => ['status' => $row->status, 'label' => $this->statusLabel($row->status), 'total' => (int) $row->total])->all();
        $categoryName = SupportedLocale::localizedNameColumn('community_categories', app()->getLocale());
        $categoryFallback = $categoryName === 'name_en'
            ? 'community_categories.name_en'
            : 'community_categories.'.$categoryName.', community_categories.name_en';
        $categoryExpression = 'COALESCE('.$categoryFallback.', police_reports.community_subcategory, police_reports.category)';
        $categoryQuery = PoliceReport::query()->where('police_reports.report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->whereNotIn('police_reports.status', PoliceReport::INVALID_STATUSES)
            ->whereBetween('police_reports.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->leftJoin('community_categories', 'community_categories.id', '=', 'police_reports.community_category_id')
            ->selectRaw($categoryExpression.' AS category, COUNT(*) AS total')
            ->groupByRaw($categoryExpression)->orderByDesc('total')->limit(10);
        $this->scopeMunicipalities($categoryQuery, $municipalities, 'police_reports');
        $categoryCounts = in_array(PoliceReport::REPORT_TYPE_COMMUNITY, $types, true)
            ? $categoryQuery->get()->map(fn ($row): array => ['category' => (string) $row->category, 'total' => (int) $row->total])->all()
            : [];
        $dailyCounts = (clone $current)->selectRaw('DATE(police_reports.created_at) AS day, police_reports.report_type, COUNT(*) AS total')
            ->groupBy('day', 'police_reports.report_type')->orderBy('day')->get()
            ->groupBy('day')->mapWithKeys(fn ($rows, string $day): array => [$day => $rows->keyBy('report_type')]);
        $days = [];
        $day = Carbon::parse($from)->startOfDay();
        $lastDay = Carbon::parse($to)->startOfDay();
        while ($day->lte($lastDay)) {
            $date = $day->toDateString();
            $community = (int) ($dailyCounts->get($date)?->get(PoliceReport::REPORT_TYPE_COMMUNITY)?->total ?? 0);
            $police = in_array(PoliceReport::REPORT_TYPE_POLICE, $types, true)
                ? (int) ($dailyCounts->get($date)?->get(PoliceReport::REPORT_TYPE_POLICE)?->total ?? 0)
                : 0;
            $days[] = ['day' => $date, 'community' => $community, 'police' => $police, 'resolved' => 0, 'total' => $community + $police];
            $day->addDay();
        }
        $firstTerminalTransition = DB::table('police_report_updates')->whereIn('new_status', $resolvedStatuses)
            ->selectRaw('police_report_id, MIN(created_at) AS resolved_at')->groupBy('police_report_id');
        $hoursExpression = DB::connection()->getDriverName() === 'sqlite'
            ? 'AVG((julianday(first_terminal.resolved_at) - julianday(police_reports.created_at)) * 24)'
            : 'AVG(TIMESTAMPDIFF(HOUR, police_reports.created_at, first_terminal.resolved_at))';
        $terminalQuery = DB::table('police_reports')->joinSub($firstTerminalTransition, 'first_terminal', 'first_terminal.police_report_id', '=', 'police_reports.id')
            ->whereIn('police_reports.report_type', $types)
            ->whereColumn('first_terminal.resolved_at', '>=', 'police_reports.created_at')
            ->whereBetween('first_terminal.resolved_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('COUNT(*) AS total, '.$hoursExpression.' AS average_hours');
        $this->scopeMunicipalities($terminalQuery, $municipalities, 'police_reports');
        $terminalUpdates = $terminalQuery->first();
        $resolvedByDayQuery = DB::table('police_reports')
            ->joinSub($firstTerminalTransition, 'first_terminal', 'first_terminal.police_report_id', '=', 'police_reports.id')
            ->whereIn('police_reports.report_type', $types)
            ->whereColumn('first_terminal.resolved_at', '>=', 'police_reports.created_at')
            ->whereBetween('first_terminal.resolved_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('DATE(first_terminal.resolved_at) AS day, COUNT(*) AS total')
            ->groupBy('day')->orderBy('day');
        $this->scopeMunicipalities($resolvedByDayQuery, $municipalities, 'police_reports');
        $resolvedByDay = $resolvedByDayQuery->get()->keyBy('day');
        foreach ($days as &$dayMetrics) {
            $dayMetrics['resolved'] = (int) ($resolvedByDay->get($dayMetrics['day'])?->total ?? 0);
        }
        unset($dayMetrics);
        $previousStart = date('Y-m-d', strtotime($from.' -'.(strtotime($to) - strtotime($from) + 86400).' seconds'));
        $previousEnd = date('Y-m-d', strtotime($from.' -1 day'));
        $previous = (clone $base)->whereBetween('created_at', [$previousStart.' 00:00:00', $previousEnd.' 23:59:59'])->count();
        $trend = $previous > 0 ? round((($periodTotal - $previous) / $previous) * 100, 1) : null;
        $municipalityRows = $scope === 'all' ? collect($municipalities)->map(function (Municipality $municipality) use ($from, $to, $types, $resolvedStatuses, $pendingStatuses): array {
            $query = PoliceReport::query()->notInvalidated()->whereIn('report_type', $types);
            $this->scopeMunicipalities($query, [$municipality], 'police_reports');
            $period = (clone $query)->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);
            $count = (clone $query)->count();
            $closed = (clone $query)->whereIn('status', $resolvedStatuses)->count();

            return ['id' => $municipality->id, 'name' => $municipality->nameFor(app()->getLocale()), 'community' => (clone $query)->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->count(), 'police' => (clone $query)->where('report_type', PoliceReport::REPORT_TYPE_POLICE)->count(), 'resolved' => $closed, 'pending' => (clone $query)->whereIn('status', $pendingStatuses)->count(), 'period' => (clone $period)->count(), 'resolution_rate' => $count > 0 ? round($closed / $count * 100, 1) : null];
        })->values()->all() : [];
        $duplicateMetrics = in_array(PoliceReport::REPORT_TYPE_COMMUNITY, $types, true)
            ? CommunityDuplicateMatch::query()->whereIn('municipality_id', $municipalityIds)
                ->whereHas('report', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY))
                ->whereHas('candidateReport', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY))
                ->selectRaw('municipality_id, review_status, COUNT(*) AS total')->groupBy('municipality_id', 'review_status')
                ->get()->groupBy('municipality_id')->map(fn ($rows): array => $rows->mapWithKeys(fn ($row): array => [$row->review_status => (int) $row->total])->all())->all()
            : [];
        $duplicateGroups = in_array(PoliceReport::REPORT_TYPE_COMMUNITY, $types, true)
            ? CommunityIssueGroup::query()->whereIn('municipality_id', $municipalityIds)->where('status', 'active')
                ->selectRaw('municipality_id, COUNT(*) AS total')->groupBy('municipality_id')->pluck('total', 'municipality_id')->map(fn ($total): int => (int) $total)->all()
            : [];
        $duplicateIntelligence = [
            'potential_matches' => array_sum(array_map('array_sum', $duplicateMetrics)),
            'confirmed_matches' => array_sum(array_map(static fn (array $statuses): int => $statuses['confirmed'] ?? 0, $duplicateMetrics)),
            'active_groups' => array_sum($duplicateGroups),
            'municipalities_with_activity' => count(array_unique([...array_keys($duplicateMetrics), ...array_keys($duplicateGroups)])),
        ];

        return ['municipality_count' => $municipalityCount, 'total' => $total, 'community_total' => $communityTotal, 'police_total' => $policeTotal, 'period_total' => $periodTotal, 'community_period' => $communityPeriod, 'police_period' => $policePeriod, 'resolved' => $resolved, 'pending' => $pending, 'in_progress' => $inProgress, 'pending_age' => $pendingAge, 'resolution_rate' => $total > 0 ? round($resolved / $total * 100, 1) : null, 'average_resolution_hours' => $terminalUpdates?->average_hours !== null ? round((float) $terminalUpdates->average_hours, 1) : null, 'status_counts' => $statusCounts, 'categories' => $categoryCounts, 'trend' => $trend, 'previous_total' => $previous, 'daily' => $days, 'municipalities' => $municipalityRows, 'duplicate_intelligence' => $duplicateIntelligence, 'refreshed_at' => now()->toIso8601String(), 'period' => ['from' => $from, 'to' => $to], 'limitations' => ['Resolution duration uses only reports with a recorded transition into a terminal status in the selected period.', 'Pending-age bands use the current age of reports without a terminal status; rejected reports are excluded.', 'Historical status distributions are unavailable because status snapshots are not stored.', 'Geographic concentration is unavailable because no verified municipal boundary dataset is configured.']];
    }

    private function key(string $scope, string $from, string $to): string
    {
        return 'analytics:'.(int) Cache::get('analytics:report-version', 1).':'.app()->getLocale().':'.$scope.':'.$from.':'.$to;
    }

    private function statusLabel(string $status): string
    {
        $communityStatuses = [
            PoliceReport::COMMUNITY_STATUS_REVIEW,
            PoliceReport::COMMUNITY_STATUS_ASSIGNED,
            PoliceReport::COMMUNITY_STATUS_SCHEDULED,
        ];
        $group = str_starts_with($status, 'community_') || in_array($status, $communityStatuses, true) ? 'community.status.' : 'police.status.';

        return __($group.$status);
    }

    /** @param EloquentBuilder<PoliceReport>|QueryBuilder $query
     * @param  array<int, Municipality>  $municipalities
     */
    private function scopeMunicipalities(EloquentBuilder|QueryBuilder $query, array $municipalities, string $table): void
    {
        $ids = array_map(static fn (Municipality $municipality): int => $municipality->id, $municipalities);
        $labels = collect($municipalities)->flatMap(fn (Municipality $municipality): array => [
            $municipality->code,
            $municipality->name_en,
            $municipality->name_sq,
            $municipality->name_sr,
        ])->filter()->map(fn (string $label): string => mb_strtolower(trim($label)))->unique()->values()->all();

        $query->where(function ($scope) use ($ids, $labels, $table): void {
            $scope->whereIn($table.'.municipality_id', $ids)
                ->orWhere(fn ($legacy) => $legacy->whereNull($table.'.municipality_id')
                    ->whereIn(DB::raw('LOWER(TRIM('.$table.'.municipality))'), $labels));
        });
    }
}
