<?php

namespace App\Http\Controllers;

use App\Http\Requests\DuplicateSuggestionsRequest;
use App\Http\Requests\ReviewCommunityDuplicateRequest;
use App\Models\CommunityCategory;
use App\Models\CommunityDuplicateMatch;
use App\Models\CommunityIssueGroup;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Services\CommunityDuplicateGroupingService;
use App\Services\DuplicateDetectionService;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DuplicateIntelligenceController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()->role === 'super_admin') {
            return view('duplicate-intelligence.aggregate', ['metrics' => $this->aggregateMetrics()]);
        }
        Gate::authorize('viewAny', CommunityDuplicateMatch::class);
        $municipalityId = (int) $request->user()->municipality_id;
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:community_categories,id'],
            'level' => ['nullable', Rule::in(['high', 'medium', 'low'])],
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'not_duplicate', 'needs_review'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $base = CommunityDuplicateMatch::query()->where('municipality_id', $municipalityId)
            ->whereHas('report', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->where('municipality_id', $municipalityId)->notInvalidated())
            ->whereHas('candidateReport', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->where('municipality_id', $municipalityId)->notInvalidated());
        $periodQuery = (clone $base)->when($filters['from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date));
        $stats = [
            'potential' => (clone $periodQuery)->count(),
            'pending' => (clone $periodQuery)->where('review_status', 'pending')->count(),
            'confirmed' => (clone $periodQuery)->where('review_status', 'confirmed')->count(),
            'rejected' => (clone $periodQuery)->where('review_status', 'not_duplicate')->count(),
            'groups' => CommunityIssueGroup::query()->where('municipality_id', $municipalityId)->where('status', 'active')->count(),
            'recent' => (clone $base)->where('created_at', '>=', now()->subDays(30))->count(),
        ];
        $matches = (clone $base)->with([
            'report:id,reference,title,description,community_category_id,municipality_id,municipality_locality_id,locality_text,community_subcategory,status,created_at',
            'candidateReport:id,reference,title,description,community_category_id,municipality_id,municipality_locality_id,locality_text,community_subcategory,status,created_at',
            'report.communityCategory' => fn ($query) => $query->select(SupportedLocale::localizedNameColumns('community_categories', ['id', 'slug'])),
            'candidateReport.communityCategory' => fn ($query) => $query->select(SupportedLocale::localizedNameColumns('community_categories', ['id', 'slug'])),
            'report.locality:id,name', 'candidateReport.locality:id,name',
            'group:id,title,status',
        ])
            ->when($filters['category'] ?? null, fn ($query, int $categoryId) => $query->whereHas('report', fn ($report) => $report->where('community_category_id', $categoryId)))
            ->when($filters['q'] ?? null, fn ($query, string $term) => $query->where(function ($matches) use ($term): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
                $matches->whereHas('report', fn ($report) => $report->where('title', 'like', $like)->orWhere('reference', 'like', $like))
                    ->orWhereHas('candidateReport', fn ($report) => $report->where('title', 'like', $like)->orWhere('reference', 'like', $like));
            }))
            ->when($filters['level'] ?? null, fn ($query, string $level) => $query->where('similarity_level', $level))
            ->when($filters['status'] ?? 'pending', fn ($query, string $status) => $query->where('review_status', $status))
            ->when($filters['from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()->paginate(12)->withQueryString();
        $groups = CommunityIssueGroup::query()->forMunicipality($municipalityId)
            ->with(['category'])->withCount('reports')->latest('updated_at')->limit(6)->get();

        return view('duplicate-intelligence.index', [
            'matches' => $matches, 'groups' => $groups, 'stats' => $stats, 'filters' => $filters,
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function suggestions(DuplicateSuggestionsRequest $request, DuplicateDetectionService $detection): JsonResponse
    {
        $data = $request->validated();
        $useAi = (bool) $data['use_ai'];
        unset($data['use_ai']);

        $result = $detection->submissionCheck($data, $request->user(), $useAi)
            + ['message' => __('duplicate_intelligence.suggestion_disclaimer')];
        if ($useAi && $result['ai_status'] !== 'completed') {
            $result['ai_status'] = 'unavailable';
            $result['status_message'] = __('duplicate_intelligence.ai_unavailable');
        }

        return response()->json($result);
    }

    public function review(ReviewCommunityDuplicateRequest $request, CommunityDuplicateMatch $match, CommunityDuplicateGroupingService $grouping): RedirectResponse
    {
        $data = $request->validated();
        $grouping->review($match, $request->user(), $data['decision'], $data['reason'] ?? null, $data['group_title'] ?? null);

        return back()->with('success', __('duplicate_intelligence.review_saved'));
    }

    public function group(CommunityIssueGroup $group): View
    {
        Gate::authorize('view', $group);
        $municipalityId = (int) request()->user()->municipality_id;
        $group->load([
            'municipality', 'category',
            'reports' => fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                ->where('municipality_id', $municipalityId)->notInvalidated()->with('communityCategory'),
            'audits.actor',
        ])->loadCount('reports');
        $group->setAttribute('reports_count', $group->reports->count());
        $statusDistribution = $group->reports()
            ->where('police_reports.report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('police_reports.municipality_id', $municipalityId)
            ->selectRaw('police_reports.status, COUNT(*) AS total')
            ->groupBy('police_reports.status')->pluck('total', 'status')->all();

        return view('duplicate-intelligence.group', compact('group', 'statusDistribution'));
    }

    public function updateGroup(Request $request, CommunityIssueGroup $group, CommunityDuplicateGroupingService $grouping): RedirectResponse
    {
        Gate::authorize('update', $group);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'status' => ['required', Rule::in(['active', 'resolved', 'closed'])],
        ]);
        $grouping->updateGroup($group, $request->user(), $data);

        return back()->with('success', __('duplicate_intelligence.group_saved'));
    }

    public function addReport(Request $request, CommunityIssueGroup $group, CommunityDuplicateGroupingService $grouping): RedirectResponse
    {
        Gate::authorize('update', $group);
        $data = $request->validate(['report_reference' => ['required', 'string', 'max:32', 'exists:police_reports,reference']]);
        $grouping->addReport($group, $request->user(), $data['report_reference']);

        return back()->with('success', __('duplicate_intelligence.report_added'));
    }

    public function removeReport(Request $request, CommunityIssueGroup $group, PoliceReport $report, CommunityDuplicateGroupingService $grouping): RedirectResponse
    {
        Gate::authorize('update', $group);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $grouping->removeReport($group, $request->user(), $report, $data['reason'] ?? null);

        return back()->with('success', __('duplicate_intelligence.report_removed'));
    }

    /** @return array<string, int> */
    private function aggregateMetrics(): array
    {
        return Cache::remember('duplicate-intelligence:global', now()->addMinutes(2), function (): array {
            $base = CommunityDuplicateMatch::query()
                ->whereHas('report', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->notInvalidated())
                ->whereHas('candidateReport', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->notInvalidated());
            $municipalityIds = PoliceReport::query()->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                ->notInvalidated()
                ->whereNotNull('municipality_id')->distinct()->pluck('municipality_id');

            return [
                'potential' => (clone $base)->count(),
                'pending' => (clone $base)->where('review_status', 'pending')->count(),
                'confirmed' => (clone $base)->where('review_status', 'confirmed')->count(),
                'rejected' => (clone $base)->where('review_status', 'not_duplicate')->count(),
                'groups' => CommunityIssueGroup::query()->whereIn('municipality_id', $municipalityIds)->where('status', 'active')->count(),
                'municipalities' => Municipality::query()->active()->whereIn('id', $municipalityIds)->count(),
            ];
        });
    }
}
