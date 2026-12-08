<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveCommunityReportRequest;
use App\Http\Requests\ApproveMunicipalityAnnouncementRequest;
use App\Http\Requests\AssignCommunityReportRequest;
use App\Http\Requests\StoreCommunityNoteRequest;
use App\Http\Requests\StoreCommunityReportRequest;
use App\Http\Requests\StoreMunicipalityAnnouncementRequest;
use App\Http\Requests\UpdateCommunityStatusRequest;
use App\Jobs\TranslateCommunityReport;
use App\Jobs\TranslateCommunityResponse;
use App\Models\CommunityCampaign;
use App\Models\CommunityCategory;
use App\Models\CommunityDuplicateMatch;
use App\Models\CommunityProjectProposal;
use App\Models\ContentTranslation;
use App\Models\MunicipalDepartment;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\MunicipalityLocality;
use App\Models\PoliceReport;
use App\Models\PoliceReportAttachment;
use App\Models\PoliceReportUpdate;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Notifications\PoliceReportUpdated;
use App\Notifications\ReportMarkedInvalid;
use App\Services\CivicRewardsService;
use App\Services\CommunityReportService;
use App\Services\DuplicateDetectionService;
use App\Services\ReportResponseEmailService;
use App\Support\CommunityReportCategories;
use App\Support\CommunityReportTranslationFields;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunityController extends Controller
{
    private const INLINE_IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const INLINE_VIDEO_MIME_TYPES = ['video/mp4', 'video/quicktime'];

    private const TRANSLATION_RETRY_COOLDOWN_MINUTES = 5;

    private const NEXT_STATUSES = [
        PoliceReport::COMMUNITY_STATUS_SUBMITTED => [PoliceReport::COMMUNITY_STATUS_RECEIVED, PoliceReport::COMMUNITY_STATUS_REVIEW],
        PoliceReport::COMMUNITY_STATUS_RECEIVED => [PoliceReport::COMMUNITY_STATUS_REVIEW, PoliceReport::COMMUNITY_STATUS_ASSIGNED, PoliceReport::COMMUNITY_STATUS_REJECTED],
        PoliceReport::COMMUNITY_STATUS_REVIEW => [PoliceReport::COMMUNITY_STATUS_ASSIGNED, PoliceReport::COMMUNITY_STATUS_SCHEDULED, PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::COMMUNITY_STATUS_REJECTED],
        PoliceReport::COMMUNITY_STATUS_ASSIGNED => [PoliceReport::COMMUNITY_STATUS_REVIEW, PoliceReport::COMMUNITY_STATUS_SCHEDULED, PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::COMMUNITY_STATUS_REJECTED],
        PoliceReport::COMMUNITY_STATUS_SCHEDULED => [PoliceReport::COMMUNITY_STATUS_REVIEW, PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::COMMUNITY_STATUS_REJECTED],
        PoliceReport::COMMUNITY_STATUS_IN_PROGRESS => [PoliceReport::COMMUNITY_STATUS_REVIEW, PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_REJECTED],
        PoliceReport::COMMUNITY_STATUS_RESOLVED => [PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::COMMUNITY_STATUS_CLOSED],
        PoliceReport::COMMUNITY_STATUS_REJECTED => [PoliceReport::COMMUNITY_STATUS_REVIEW, PoliceReport::COMMUNITY_STATUS_CLOSED],
        PoliceReport::COMMUNITY_STATUS_CLOSED => [],
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()?->role !== 'super_admin', 403);
        $filters = $this->publicReportFilters($request);
        $citizen = $request->user()?->role === 'citizen';
        $municipality = $citizen ? $request->user()->municipality : null;
        $municipalityId = $municipality?->id;
        $municipalities = $citizen ? collect() : Municipality::query()->where('is_active', true)->orderBy('name_en')->get();
        $baseQuery = $this->publicReports();
        if ($citizen) {
            $this->scopeToCitizenMunicipality($baseQuery, $municipalityId);
        }
        $totals = [
            'approved' => (clone $baseQuery)->count(),
            'in_progress' => (clone $baseQuery)->where('status', PoliceReport::COMMUNITY_STATUS_IN_PROGRESS)->count(),
            'resolved' => (clone $baseQuery)->whereIn('status', [
                PoliceReport::COMMUNITY_STATUS_RESOLVED,
                PoliceReport::COMMUNITY_STATUS_CLOSED,
            ])->count(),
            'municipalities' => (clone $baseQuery)->distinct('municipality_id')->count('municipality_id'),
        ];

        $reportsQuery = $this->publicReports()
            ->with(['municipalityRecord', 'communityCategory'])
            ->when($citizen, fn (Builder $query) => $this->scopeToCitizenMunicipality($query, $municipalityId))
            ->when(! $citizen && ($filters['municipality'] ?? null), fn (Builder $query, int $id) => $query->where('municipality_id', $id))
            ->when($filters['category'] ?? null, fn (Builder $query, int $id) => $query->where('community_category_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('public_approved_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('public_approved_at', '<=', $date))
            ->when($filters['locality'] ?? null, fn (Builder $query, string $locality) => $query->where(function (Builder $search) use ($locality): void {
                $like = '%'.$locality.'%';
                $search->where('public_location_description', 'like', $like)
                    ->orWhereHas('locality', fn (Builder $related) => $related->where('name', 'like', $like));
            }))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $this->applyPublicReportSearch($query, $term))
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn (Builder $query) => $query->oldest('public_approved_at'), fn (Builder $query) => $query->latest('public_approved_at'));
        $reports = $reportsQuery->paginate(12)->withQueryString();
        $this->loadReportDisplayTranslations($reports, ['public_title', 'public_description'], true);

        $announcements = MunicipalityAnnouncement::query()
            ->visible()
            ->with('municipality')
            ->when($citizen, fn (Builder $query) => $this->scopeToCitizenMunicipality($query, $municipalityId))
            ->latest('published_at')
            ->limit(4)
            ->get();

        $activities = VolunteerActivity::query()->published()->where('starts_at', '>', now())
            ->when($citizen, fn (Builder $query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipalityId))
            ->with('municipality')->orderBy('starts_at')->limit(3)->get();
        $campaigns = CommunityCampaign::query()->published()->whereDate('ends_on', '>=', today())
            ->when($citizen, fn (Builder $query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipalityId))
            ->with('municipality')->orderBy('starts_on')->limit(3)->get();
        $projects = CommunityProjectProposal::query()->publiclyVisible()
            ->when($citizen, fn (Builder $query) => $this->scopeToCitizenMunicipality($query, $municipalityId))
            ->with('municipality')->latest()->limit(3)->get();

        return view('community.index', [
            'municipalities' => $municipalities,
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'reports' => $reports,
            'announcements' => $announcements,
            'totals' => $totals,
            'selectedMunicipality' => (int) ($filters['municipality'] ?? 0),
            'selectedCategory' => (int) ($filters['category'] ?? 0),
            'filters' => $filters,
            'citizenMunicipality' => $municipality,
            'needsMunicipality' => $citizen && ! $municipality,
            'activities' => $activities,
            'campaigns' => $campaigns,
            'projects' => $projects,
        ]);
    }

    public function directory(Request $request): View
    {
        abort_unless($request->user()?->role !== 'super_admin', 403);
        $filters = $this->publicReportFilters($request);
        $citizen = $request->user()?->role === 'citizen';
        $municipality = $citizen ? $request->user()->municipality : null;
        $municipalityId = $municipality?->id;
        $reports = $this->publicReports()
            ->with(['municipalityRecord', 'locality', 'communityCategory'])
            ->when($citizen, fn (Builder $query) => $this->scopeToCitizenMunicipality($query, $municipalityId))
            ->when(! $citizen && ($filters['municipality'] ?? null), fn (Builder $query, int $id) => $query->where('municipality_id', $id))
            ->when($filters['category'] ?? null, fn (Builder $query, int $id) => $query->where('community_category_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('public_approved_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('public_approved_at', '<=', $date))
            ->when($filters['locality'] ?? null, fn (Builder $query, string $locality) => $query->where(function (Builder $search) use ($locality): void {
                $like = '%'.$locality.'%';
                $search->where('public_location_description', 'like', $like)
                    ->orWhereHas('locality', fn (Builder $related) => $related->where('name', 'like', $like));
            }))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $this->applyPublicReportSearch($query, $term))
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn (Builder $query) => $query->oldest('public_approved_at'), fn (Builder $query) => $query->latest('public_approved_at'))
            ->paginate(18)
            ->withQueryString();
        $this->loadReportDisplayTranslations($reports, ['public_title', 'public_description'], true);

        return view('community.directory', [
            'reports' => $reports,
            'municipalities' => $citizen ? collect() : Municipality::query()->where('is_active', true)->orderBy('name_en')->get(),
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'filters' => $filters,
            'citizenMunicipality' => $municipality,
            'needsMunicipality' => $citizen && ! $municipality,
        ]);
    }

    public function municipality(Municipality $municipality): View
    {
        abort_unless(auth()->user()?->role !== 'super_admin', 403);
        abort_unless($municipality->is_active, 404);
        if (auth()->user()?->role === 'citizen') {
            abort_unless(auth()->user()->municipality_id === $municipality->id, 404);
        }

        $reports = $this->publicReports()
            ->where('municipality_id', $municipality->id)
            ->with('communityCategory')
            ->latest('public_approved_at')
            ->limit(6)
            ->get();
        $this->loadReportDisplayTranslations($reports, ['public_title', 'public_description'], true);

        return view('community.municipality', [
            'municipality' => $municipality,
            'reports' => $reports,
            'announcements' => $municipality->announcements()->visible()->latest('published_at')->get(),
            'statistics' => [
                'approved' => $this->publicReports()->where('municipality_id', $municipality->id)->count(),
                'resolved' => $this->publicReports()->where('municipality_id', $municipality->id)
                    ->whereIn('status', [PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED])->count(),
            ],
        ]);
    }

    public function publicShow(PoliceReport $report): View
    {
        abort_unless(auth()->user()?->role !== 'super_admin', 403);
        abort_unless(
            $report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
                && $report->is_public
                && $report->status !== PoliceReport::COMMUNITY_STATUS_INVALID
                && $report->public_approved_at !== null,
            404,
        );

        $report->load(['municipalityRecord', 'communityCategory']);
        $this->loadReportDisplayTranslations([$report], ['public_title', 'public_description'], true);

        return view('community.public-report', [
            'report' => $report,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless(auth()->check(), 403);

        $fields = $request->session()->get('errors')?->getBag('default')->keys() ?? [];
        $initialStep = 1;
        if (array_intersect($fields, ['municipality_id', 'municipality_locality_id', 'locality_text', 'street_name', 'latitude', 'longitude', 'location_confirmed', 'location_description'])) {
            $initialStep = 2;
        } elseif (array_intersect($fields, ['title', 'description', 'incident_date', 'incident_time', 'additional_context', 'category_details'])) {
            $initialStep = 3;
        } elseif (count(array_filter($fields, fn (string $field): bool => str_starts_with($field, 'photos'))) > 0) {
            $initialStep = 4;
        } elseif (in_array('confirm_accuracy', $fields, true)) {
            $initialStep = 5;
        }

        $submissionKey = $request->session()->get('community_report_submission_key');
        if (! is_string($submissionKey)) {
            $submissionKey = (string) Str::uuid();
            $request->session()->put('community_report_submission_key', $submissionKey);
        }

        return view('community.reports.create', [
            'municipalities' => Municipality::query()->where('is_active', true)->orderBy('name_en')->get(),
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'localities' => MunicipalityLocality::query()
                ->where('is_active', true)
                ->when(old('municipality_id'), fn (Builder $query, string $id) => $query->where('municipality_id', $id))
                ->orderBy('name')->get(),
            'subcategories' => CommunityReportCategories::SUBCATEGORIES,
            'detailFields' => CommunityReportCategories::DETAIL_FIELDS,
            'initialStep' => $initialStep,
            'submissionKey' => $submissionKey,
        ]);
    }

    public function localities(Municipality $municipality): JsonResponse
    {
        abort_unless($municipality->is_active, 404);

        return response()->json($municipality->localities()
            ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']));
    }

    public function store(StoreCommunityReportRequest $request, DuplicateDetectionService $detection, CommunityReportService $reports): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $duplicateMatches = $detection->verifySubmissionCheck(
            $data['duplicate_check_token'],
            $data,
            $request->user(),
        );

        if ($duplicateMatches === null) {
            throw ValidationException::withMessages(['duplicate_check_token' => __('duplicate_intelligence.check_expired')]);
        }

        if ($duplicateMatches !== [] && ! (bool) $data['duplicate_warning_acknowledged']) {
            throw ValidationException::withMessages(['duplicate_warning_acknowledged' => __('duplicate_intelligence.confirm_warning')]);
        }

        unset($data['duplicate_check_token'], $data['duplicate_warning_acknowledged']);
        $report = $reports->create(
            $request->user(),
            $data,
            $request->file('photos', []),
            $request->file('videos', []),
            $duplicateMatches,
        );
        $request->session()->forget('community_report_submission_key');

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('community.reports.show', $report)]);
        }

        return redirect()->route('community.reports.show', $report)->with('success', __('community.form.submitted'));
    }

    public function myReports(Request $request): View
    {
        abort_unless($request->user()->role !== 'super_admin', 403);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:32'],
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'locality' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:community_categories,id'],
            'subcategory' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_diff(PoliceReport::COMMUNITY_STATUSES, [PoliceReport::COMMUNITY_STATUS_INVALID]))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);
        $reports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->notInvalidated()
            ->where('user_id', $request->user()->id)
            ->with([
                'municipalityRecord', 'communityCategory',
                'duplicateWarnings' => fn ($query) => $query->where('review_status', '!=', 'not_duplicate'),
            ])
            ->when($filters['municipality'] ?? null, fn (Builder $query, int $id) => $query->where('municipality_id', $id))
            ->when($filters['locality'] ?? null, fn (Builder $query, string $locality) => $query->where(function (Builder $search) use ($locality): void {
                $like = '%'.$locality.'%';
                $search->where('location_description', 'like', $like)
                    ->orWhere('locality_text', 'like', $like)
                    ->orWhere('street_name', 'like', $like)
                    ->orWhereHas('locality', fn (Builder $related) => $related->where('name', 'like', $like));
            }))
            ->when($filters['reference'] ?? null, fn (Builder $query, string $reference) => $query->where('reference', 'like', '%'.$reference.'%'))
            ->when($filters['category'] ?? null, fn (Builder $query, int $category) => $query->where('community_category_id', $category))
            ->when($filters['subcategory'] ?? null, fn (Builder $query, string $subcategory) => $query->where('community_subcategory', $subcategory))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(function (Builder $search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('reference', 'like', $like)->orWhere('title', 'like', $like)
                    ->orWhere('locality_text', 'like', $like)->orWhere('street_name', 'like', $like);
            }))
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn (Builder $query) => $query->oldest(), fn (Builder $query) => $query->latest())
            ->paginate(12)
            ->withQueryString();
        $this->loadReportDisplayTranslations($reports, ['title']);

        return view('community.reports.index', [
            'reports' => $reports,
            'filters' => $filters,
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'municipalities' => Municipality::query()->where('is_active', true)->orderBy('name_en')->get(),
            'subcategoryOptions' => collect(CommunityReportCategories::SUBCATEGORIES)->flatMap(fn (array $items): array => array_keys($items))->unique()->values(),
        ]);
    }

    public function show(PoliceReport $report): View
    {
        abort_unless(auth()->user()->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        abort_if($report->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);
        Gate::authorize('viewCommunity', $report);

        $canManage = auth()->user()->can('manageCommunity', $report);
        $report->load([
            'municipalityRecord',
            'locality',
            'communityCategory',
            'municipalDepartment',
            'assignedTo',
            'attachments',
            'updates' => fn ($query) => $query->when(! $canManage, fn ($updates) => $updates->where('is_internal', false))->latest(),
            'updates.staffUser',
            'updates.municipalDepartment',
        ]);
        $report->load(['duplicateWarnings' => function ($query) use ($report): void {
            $query->where('review_status', '!=', 'not_duplicate')
                ->where(function (Builder $query) use ($report): void {
                    $query->whereHas('report', fn (Builder $candidate) => $candidate->where('id', '!=', $report->id)->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                        ->where('is_public', true)->whereNotNull('public_approved_at')->whereNotNull('public_title')->whereNotNull('public_description'))
                        ->orWhereHas('candidateReport', fn (Builder $candidate) => $candidate->where('id', '!=', $report->id)->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                            ->where('is_public', true)->whereNotNull('public_approved_at')->whereNotNull('public_title')->whereNotNull('public_description'));
                });
        }, 'duplicateWarnings.report.communityCategory', 'duplicateWarnings.candidateReport.communityCategory']);
        $duplicateMatches = $canManage
            ? CommunityDuplicateMatch::query()
                ->where('municipality_id', $report->municipality_id)
                ->where(fn (Builder $query) => $query->where('report_id', $report->id)->orWhere('candidate_report_id', $report->id))
                ->whereHas('report', fn (Builder $query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->where('municipality_id', $report->municipality_id))
                ->whereHas('candidateReport', fn (Builder $query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->where('municipality_id', $report->municipality_id))
                ->with([
                    'report:id,reference,title,description,municipality_id,municipality,public_title,community_category_id,status,created_at,is_public,public_approved_at',
                    'candidateReport:id,reference,title,description,municipality_id,municipality,public_title,community_category_id,status,created_at,is_public,public_approved_at',
                    'report.communityCategory' => fn ($query) => $query->select(SupportedLocale::localizedNameColumns('community_categories', ['id'])),
                    'candidateReport.communityCategory' => fn ($query) => $query->select(SupportedLocale::localizedNameColumns('community_categories', ['id'])),
                    'report.attachments', 'candidateReport.attachments',
                    'report.municipalityRecord', 'candidateReport.municipalityRecord',
                    'warningReport:id,reference', 'reviewer:id,name', 'group:id,title',
                ])->latest()->get()
            : collect();
        $this->loadReportDisplayTranslations([$report], array_keys(CommunityReportTranslationFields::forReport($report)));

        return view('community.reports.show', [
            'report' => $report,
            'canManage' => $canManage,
            'canInvalidate' => auth()->user()->can('invalidateCommunity', $report),
            'canApprove' => in_array(auth()->user()->role, ['municipal_admin', 'super_admin'], true) && $canManage,
            'nextStatuses' => self::NEXT_STATUSES[$report->status] ?? [],
            'duplicateMatches' => $duplicateMatches,
        ]);
    }

    public function downloadAttachment(PoliceReport $report, PoliceReportAttachment $attachment): StreamedResponse
    {
        abort_unless(auth()->user()->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        abort_if($report->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);
        Gate::authorize('viewCommunity', $report);
        abort_unless($attachment->police_report_id === $report->id, 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            basename($attachment->original_name),
            ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function previewAttachment(PoliceReport $report, PoliceReportAttachment $attachment): StreamedResponse
    {
        abort_unless(auth()->user()->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        abort_if($report->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);
        Gate::authorize('viewCommunity', $report);
        abort_unless($attachment->police_report_id === $report->id, 404);
        abort_unless(in_array(strtolower($attachment->mime_type), [...self::INLINE_IMAGE_MIME_TYPES, ...self::INLINE_VIDEO_MIME_TYPES], true), 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $mimeType = strtolower($attachment->mime_type);
        $contentSecurityPolicy = in_array($mimeType, self::INLINE_VIDEO_MIME_TYPES, true)
            ? "default-src 'none'; media-src 'self' blob:; sandbox"
            : "default-src 'none'; sandbox";

        return Storage::disk($attachment->disk)->response(
            $attachment->path,
            basename($attachment->original_name),
            [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => $contentSecurityPolicy,
                'Cache-Control' => 'private, no-store, max-age=0',
                'Cross-Origin-Resource-Policy' => 'same-origin',
            ],
            'inline',
        );
    }

    public function staffIndex(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['municipal_staff', 'municipal_admin'], true), 403);
        abort_unless($request->user()->municipality_id !== null, 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:32'],
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'category' => ['nullable', 'integer', 'exists:community_categories,id'],
            'subcategory' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_diff(PoliceReport::COMMUNITY_STATUSES, [PoliceReport::COMMUNITY_STATUS_INVALID]))],
            'locality' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:160'],
            'duplicate_status' => ['nullable', 'string', 'in:possible,confirmed,not_duplicate,already_addressed'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);
        $reports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->notInvalidated()
            ->where('municipality_id', $request->user()->municipality_id)
            ->when($filters['duplicate_status'] ?? null, function (Builder $query, string $status): void {
                $query->where(function (Builder $matches) use ($status): void {
                    $statuses = $status === 'possible' ? ['pending', 'needs_review'] : [$status];
                    $matches->whereHas('duplicateMatches', fn (Builder $duplicate) => $duplicate->whereIn('review_status', $statuses))
                        ->orWhereHas('duplicateMatchesAsCandidate', fn (Builder $duplicate) => $duplicate->whereIn('review_status', $statuses));
                });
            })
            ->when($filters['municipality'] ?? null, fn (Builder $query, int $id) => $query->where('municipality_id', $id))
            ->when($filters['category'] ?? null, fn (Builder $query, int $id) => $query->where('community_category_id', $id))
            ->when($filters['subcategory'] ?? null, fn (Builder $query, string $subcategory) => $query->where('community_subcategory', $subcategory))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['locality'] ?? null, fn (Builder $query, string $locality) => $query->where(function (Builder $search) use ($locality): void {
                $like = '%'.$locality.'%';
                $search->where('location_description', 'like', $like)
                    ->orWhere('locality_text', 'like', $like)
                    ->orWhere('street_name', 'like', $like)
                    ->orWhereHas('locality', fn (Builder $related) => $related->where('name', 'like', $like));
            }))
            ->when($filters['department'] ?? null, fn (Builder $query, string $name) => $query->where(function (Builder $search) use ($name): void {
                $like = '%'.$name.'%';
                $search->where('municipal_department_name', 'like', $like)
                    ->orWhereHas('municipalDepartment', fn (Builder $department) => $department->where('name', 'like', $like));
            }))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['reference'] ?? null, fn (Builder $query, string $reference) => $query->where('reference', 'like', '%'.$reference.'%'))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(function (Builder $search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('reference', 'like', $like)->orWhere('title', 'like', $like)
                    ->orWhere('locality_text', 'like', $like)->orWhere('street_name', 'like', $like);
            }))
            ->with(['municipalityRecord', 'communityCategory', 'municipalDepartment', 'assignedTo', 'duplicateMatches', 'duplicateMatchesAsCandidate'])
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn (Builder $query) => $query->oldest(), fn (Builder $query) => $query->latest())
            ->paginate(20)
            ->withQueryString();

        $this->loadReportDisplayTranslations($reports, ['title']);

        $municipalityId = $request->user()->municipality_id;

        return view('community.staff.index', [
            'reports' => $reports,
            'filters' => $filters,
            'municipalities' => Municipality::query()->where('is_active', true)->orderBy('name_en')->get(),
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'subcategoryOptions' => collect(CommunityReportCategories::SUBCATEGORIES)->flatMap(fn (array $items): array => array_keys($items))->unique()->values(),
            'categoryStatistics' => PoliceReport::query()->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                ->notInvalidated()
                ->where('municipality_id', $municipalityId)
                ->selectRaw('community_category_id, COUNT(*) as report_count')
                ->groupBy('community_category_id')->with('communityCategory')->get(),
        ]);
    }

    public function invalidatedIndex(Request $request): View
    {
        abort_unless($request->user()->role === 'municipal_admin', 403);
        abort_unless($request->user()->municipality_id !== null, 403);

        $reports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('municipality_id', $request->user()->municipality_id)
            ->where('status', PoliceReport::COMMUNITY_STATUS_INVALID)
            ->with(['updates' => fn ($query) => $query->where('action', 'invalid')->latest('id')])
            ->latest('updated_at')
            ->paginate(20);

        return view('community.reports.invalidated-index', compact('reports'));
    }

    public function invalidatedShow(Request $request, PoliceReport $report): View
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        abort_unless($report->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);
        Gate::authorize('invalidateCommunity', $report);

        $report->load(['user', 'updates' => fn ($query) => $query->with('staffUser')->latest()]);

        return view('community.reports.invalidated-show', compact('report'));
    }

    public function updateStatus(UpdateCommunityStatusRequest $request, PoliceReport $report, CivicRewardsService $rewards): RedirectResponse
    {
        $data = $request->validated();
        $response = DB::transaction(function () use ($request, $report, $data, $rewards): PoliceReportUpdate {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('manageCommunity', $lockedReport);

            if ($lockedReport->report_type !== PoliceReport::REPORT_TYPE_COMMUNITY) {
                abort(404);
            }
            abort_if($lockedReport->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);
            if (! in_array($data['status'], self::NEXT_STATUSES[$lockedReport->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => __('community.staff.invalid_transition')]);
            }

            $previous = $lockedReport->status;
            $previousDepartmentName = $lockedReport->municipal_department_name ?? $lockedReport->municipalDepartment?->name;
            $newDepartmentName = filled($data['municipal_department_name'] ?? null)
                ? trim($data['municipal_department_name'])
                : $previousDepartmentName;
            $lockedReport->update([
                'status' => $data['status'],
                'municipal_department_id' => filled($data['municipal_department_name'] ?? null)
                    ? $this->matchingDepartmentId($lockedReport, $newDepartmentName)
                    : $lockedReport->municipal_department_id,
                'municipal_department_name' => filled($data['municipal_department_name'] ?? null)
                    ? $newDepartmentName
                    : $lockedReport->municipal_department_name,
                'resolution_details' => $data['resolution_details'] ?? $lockedReport->resolution_details,
                'referred_institution' => $data['referred_institution'] ?? $lockedReport->referred_institution,
            ]);
            $response = $lockedReport->updates()->create([
                'previous_status' => $previous,
                'new_status' => $data['status'],
                'description' => $data['description'],
                'staff_user_id' => $request->user()->id,
                'is_internal' => false,
                'action' => 'status',
                'municipal_department_id' => $lockedReport->municipal_department_id,
            ]);
            if (filled($data['municipal_department_name'] ?? null) && $newDepartmentName !== $previousDepartmentName) {
                $lockedReport->updates()->create([
                    'new_status' => $lockedReport->status,
                    'description' => __('community_assignment.assignment_recorded_details', [
                        'department' => $newDepartmentName,
                        'assigned_to' => $lockedReport->assigned_to_name ?? $lockedReport->assignedTo?->name ?? '—',
                        'institution' => $lockedReport->referred_institution ?? '—',
                    ]),
                    'staff_user_id' => $request->user()->id,
                    'is_internal' => true,
                    'action' => 'assignment',
                    'municipal_department_id' => $lockedReport->municipal_department_id,
                ]);
            }
            $rewards->reconcileCommunityReport($lockedReport, $request->user());

            $lockedReport->user?->notify(new PoliceReportUpdated($lockedReport, $data['status']));

            return $response;
        });

        $recipientLocale = SupportedLocale::contains($response->policeReport?->user?->preferred_locale)
            ? $response->policeReport->user->preferred_locale
            : 'en';
        $sourceLocale = SupportedLocale::contains(app()->getLocale()) ? app()->getLocale() : 'en';
        if ($recipientLocale === $sourceLocale) {
            app(ReportResponseEmailService::class)->queueFor($response);
        } else {
            TranslateCommunityResponse::dispatch($response->id, $sourceLocale)->afterCommit();
        }

        return back()->with('success', __('community.staff.status_saved'));
    }

    public function invalidate(Request $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        Gate::authorize('invalidateCommunity', $report);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_invalidation' => ['accepted'],
        ]);

        $invalidatedReport = DB::transaction(function () use ($request, $report, $data): PoliceReport {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('invalidateCommunity', $lockedReport);
            abort_unless($lockedReport->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
            abort_if($lockedReport->status === PoliceReport::COMMUNITY_STATUS_INVALID, 409);

            $previousStatus = $lockedReport->status;
            $lockedReport->update(['status' => PoliceReport::COMMUNITY_STATUS_INVALID]);
            $lockedReport->updates()->create([
                'previous_status' => $previousStatus,
                'new_status' => PoliceReport::COMMUNITY_STATUS_INVALID,
                'description' => $data['reason'],
                'staff_user_id' => $request->user()->id,
                'is_internal' => false,
                'action' => 'invalid',
            ]);

            return $lockedReport->load('user');
        });

        $invalidatedReport->user?->notify(new ReportMarkedInvalid($invalidatedReport, $data['reason']));

        return redirect()->route('community.staff.reports.invalidated.show', $invalidatedReport)->with('success', __('report_moderation.invalidated'));
    }

    public function restoreValidity(Request $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        Gate::authorize('invalidateCommunity', $report);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_restoration' => ['accepted'],
        ]);

        DB::transaction(function () use ($request, $report, $data): void {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('invalidateCommunity', $lockedReport);
            abort_unless($lockedReport->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
            abort_unless($lockedReport->status === PoliceReport::COMMUNITY_STATUS_INVALID, 409);
            $invalidation = $lockedReport->updates()->where('action', 'invalid')->latest('id')->first();
            abort_unless($invalidation?->previous_status !== null, 409);

            $restoredStatus = $invalidation->previous_status;
            $lockedReport->update(['status' => $restoredStatus]);
            $lockedReport->updates()->create([
                'previous_status' => PoliceReport::COMMUNITY_STATUS_INVALID,
                'new_status' => $restoredStatus,
                'description' => $data['reason'],
                'staff_user_id' => $request->user()->id,
                'is_internal' => false,
                'action' => 'validity_restored',
            ]);
        });

        return redirect()->route('community.reports.show', $report)->with('success', __('report_moderation.restored'));
    }

    public function assign(AssignCommunityReportRequest $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        $data = $request->validated();
        DB::transaction(function () use ($request, $report, $data): void {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('manageCommunity', $lockedReport);
            abort_unless($lockedReport->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
            abort_if($lockedReport->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);

            $departmentName = trim((string) ($data['municipal_department_name'] ?? ''));
            $assignedToName = trim((string) ($data['assigned_to_name'] ?? ''));
            $matchingUsers = $assignedToName === '' ? collect() : User::query()
                ->where('municipality_id', $lockedReport->municipality_id)
                ->whereIn('role', ['municipal_staff', 'municipal_admin'])
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($assignedToName)])
                ->limit(2)->get(['id']);
            $assignedUser = $matchingUsers->count() === 1 ? $matchingUsers->first() : null;

            $lockedReport->update([
                'municipal_department_name' => $departmentName !== '' ? $departmentName : null,
                'municipal_department_id' => $departmentName !== '' ? $this->matchingDepartmentId($lockedReport, $departmentName) : null,
                'assigned_to_name' => $assignedToName !== '' ? $assignedToName : null,
                'assigned_to_user_id' => $assignedUser?->id,
                'referred_institution' => filled($data['referred_institution'] ?? null) ? trim($data['referred_institution']) : null,
            ]);

            $lockedReport->updates()->create([
                'new_status' => $lockedReport->status,
                'description' => __('community_assignment.assignment_recorded_details', [
                    'department' => $lockedReport->municipal_department_name ?: ($lockedReport->municipalDepartment?->name ?? '—'),
                    'assigned_to' => $lockedReport->assigned_to_name ?: ($lockedReport->assignedTo?->name ?? '—'),
                    'institution' => $lockedReport->referred_institution ?? '—',
                ]),
                'staff_user_id' => $request->user()->id,
                'is_internal' => true,
                'action' => 'assignment',
                'municipal_department_id' => $lockedReport->municipal_department_id,
            ]);
        });

        return back()->with('success', __('community.staff.assignment_saved'));
    }

    private function matchingDepartmentId(PoliceReport $report, string $name): ?int
    {
        return MunicipalDepartment::query()
            ->where('municipality_id', $report->municipality_id)
            ->where('is_active', true)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])
            ->value('id');
    }

    public function storeInternalNote(StoreCommunityNoteRequest $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        abort_if($report->status === PoliceReport::COMMUNITY_STATUS_INVALID, 404);
        $report->updates()->create([
            'description' => $request->validated('description'),
            'staff_user_id' => $request->user()->id,
            'is_internal' => true,
            'action' => 'note',
        ]);

        return back()->with('success', __('community.staff.note_saved'));
    }

    public function approve(ApproveCommunityReportRequest $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
        $data = $request->validated();
        $approvedReport = DB::transaction(function () use ($request, $report, $data): PoliceReport {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('manageCommunity', $lockedReport);
            abort_unless($lockedReport->report_type === PoliceReport::REPORT_TYPE_COMMUNITY, 404);
            abort_if($lockedReport->status === PoliceReport::COMMUNITY_STATUS_INVALID, 409);

            $lockedReport->update([
                'is_public' => true,
                'public_title' => $data['public_title'],
                'public_description' => $data['public_description'],
                'public_location_description' => $data['public_location_description'],
                'public_approved_by_user_id' => $request->user()->id,
                'public_approved_at' => now(),
            ]);
            $lockedReport->updates()->create([
                'new_status' => $lockedReport->status,
                'description' => __('community.staff.public_approval_recorded'),
                'staff_user_id' => $request->user()->id,
                'is_internal' => true,
                'action' => 'public_approval',
            ]);

            return $lockedReport;
        });
        if ($approvedReport->ai_processing_consent_at !== null) {
            try {
                TranslateCommunityReport::dispatch($approvedReport->id, true);
            } catch (\Throwable $exception) {
                Log::warning('Public community report translation could not be queued.', [
                    'report_id' => $approvedReport->id,
                    'exception' => $exception::class,
                ]);
            }
        }

        return back()->with('success', __('community.staff.approved'));
    }

    public function announcements(Request $request): View
    {
        $citizen = $request->user()?->role === 'citizen';
        $municipality = $citizen ? $request->user()->municipality : null;
        $municipalities = $citizen ? collect() : Municipality::query()->where('is_active', true)->orderBy('name_en')->get();
        $announcements = MunicipalityAnnouncement::query()
            ->visible()
            ->with('municipality')
            ->when($citizen, fn (Builder $query) => $this->scopeToCitizenMunicipality($query, $municipality?->id))
            ->when(! $citizen && $request->integer('municipality'), fn (Builder $query, int $id) => $query->where('municipality_id', $id))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('community.announcements.index', compact('announcements', 'municipalities') + [
            'citizenMunicipality' => $municipality,
            'needsMunicipality' => $citizen && ! $municipality,
        ]);
    }

    public function manageAnnouncements(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['municipal_admin', 'super_admin'], true), 403);
        abort_unless($request->user()->role === 'super_admin' || $request->user()->municipality_id !== null, 403);
        $municipalityContext = $request->user()->role === 'super_admin'
            ? $request->validate(['municipality_id' => ['nullable', 'integer', 'exists:municipalities,id']])['municipality_id'] ?? null
            : null;

        $announcements = MunicipalityAnnouncement::query()
            ->with(['municipality', 'creator'])
            ->when(
                $request->user()->role !== 'super_admin',
                fn (Builder $query) => $query->where('municipality_id', $request->user()->municipality_id),
            )
            ->when($request->user()->role === 'super_admin' && $municipalityContext !== null,
                fn (Builder $query) => $query->where('municipality_id', $municipalityContext))
            ->latest()
            ->paginate(20);

        return view('community.announcements.manage', compact('announcements'));
    }

    public function approveAnnouncement(
        ApproveMunicipalityAnnouncementRequest $request,
        MunicipalityAnnouncement $announcement,
    ): RedirectResponse {
        $data = $request->validated();
        $isPublished = filter_var($data['is_published'], FILTER_VALIDATE_BOOL);
        $announcement->update([
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($data['published_at'] ?? $announcement->published_at ?? now()) : null,
            'expires_at' => $isPublished ? ($data['expires_at'] ?? $announcement->expires_at) : null,
            'approved_by_user_id' => $isPublished ? $request->user()->id : null,
        ]);

        return back()->with('success', __('community.announcements.approval_saved'));
    }

    public function createAnnouncement(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['municipal_staff', 'municipal_admin', 'super_admin'], true), 403);
        abort_unless($request->user()->role === 'super_admin' || $request->user()->municipality_id !== null, 403);

        $municipalities = Municipality::query()->where('is_active', true)
            ->when($request->user()->role !== 'super_admin', fn (Builder $query) => $query->whereKey($request->user()->municipality_id))
            ->orderBy('name_en')->get();

        return view('community.announcements.create', compact('municipalities'));
    }

    public function storeAnnouncement(StoreMunicipalityAnnouncementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isAdmin = in_array($request->user()->role, ['municipal_admin', 'super_admin'], true);
        MunicipalityAnnouncement::create([
            'municipality_id' => $data['municipality_id'],
            'created_by_user_id' => $request->user()->id,
            'approved_by_user_id' => $isAdmin && $request->boolean('is_published') ? $request->user()->id : null,
            'title' => $data['title'],
            'description' => $data['description'],
            'category' => $data['category'],
            'image_path' => null,
            'published_at' => $isAdmin && $request->boolean('is_published') ? ($data['published_at'] ?? now()) : null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_published' => $isAdmin && $request->boolean('is_published'),
        ]);

        return redirect()->route('community.announcements.index')->with('success', __('community.announcements.saved'));
    }

    private function publicReports(): Builder
    {
        return PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('status', '!=', PoliceReport::COMMUNITY_STATUS_INVALID)
            ->where('is_public', true)
            ->whereNotNull('public_approved_at')
            ->whereNotNull('public_title')
            ->whereNotNull('public_description');
    }

    /** @param iterable<PoliceReport> $reports
     * @param  list<string>  $fields
     */
    private function loadReportDisplayTranslations(iterable $reports, array $fields, bool $publicSummary = false): void
    {
        $reports = collect($reports instanceof AbstractPaginator ? $reports->getCollection() : $reports);
        if ($reports->isEmpty()) {
            return;
        }

        $displayLocale = SupportedLocale::normalize(app()->getLocale()) ?? 'en';
        $translations = ContentTranslation::query()
            ->where('content_type', 'community_report')
            ->whereIn('content_id', $reports->pluck('id'))
            ->whereIn('field', $fields)
            ->whereIn('target_locale', SupportedLocale::storageAliases($displayLocale))
            ->get()
            ->groupBy(fn (ContentTranslation $translation): string => $translation->content_id.'|'.$translation->field);

        foreach ($reports as $report) {
            $report->setAttribute('community_original_locale', SupportedLocale::normalize($report->community_original_locale));
            $displayTranslations = [];
            $pendingFields = [];
            $processingFields = [];
            $reviewFields = [];
            $failedFields = [];
            $shouldDispatchTranslation = false;
            foreach ($fields as $field) {
                $sourceText = CommunityReportTranslationFields::value($report, $field);
                $hasTranslationSource = $report->ai_processing_consent_at !== null
                    && ($report->community_original_locale === null || $report->community_original_locale !== $displayLocale)
                    && filled($sourceText);
                $sourceHash = hash('sha256', (string) CommunityReportTranslationFields::value($report, $field));
                $translation = $translations->get($report->id.'|'.$field, collect())
                    ->first(fn (ContentTranslation $candidate): bool => hash_equals($candidate->source_hash, $sourceHash));

                if ($translation === null && $hasTranslationSource) {
                    $pendingFields[] = $field;
                    $shouldDispatchTranslation = true;
                } elseif ($translation?->status === 'pending') {
                    $pendingFields[] = $field;
                    $shouldDispatchTranslation = $shouldDispatchTranslation || $hasTranslationSource;
                } elseif ($translation?->status === 'approved' && filled($translation->translated_text)) {
                    $displayTranslations[$field] = $translation->translated_text;
                } elseif ($translation?->status === 'needs_review' && filled($translation->generated_translation)) {
                    $displayTranslations[$field] = $translation->generated_translation;
                    $reviewFields[] = $field;
                } elseif ($translation?->status === 'processing') {
                    $processingFields[] = $field;
                } elseif ($translation?->status === 'needs_review') {
                    $reviewFields[] = $field;
                } elseif ($translation?->status === 'failed') {
                    $failedFields[] = $field;
                    $sourceWasIdentified = SupportedLocale::contains($report->community_original_locale);
                    $isPastRetryCooldown = $translation->updated_at?->lessThan(now()->subMinutes(self::TRANSLATION_RETRY_COOLDOWN_MINUTES)) ?? false;
                    $canRetry = $translation->error_code !== 'source_language_unknown' || $sourceWasIdentified;
                    $shouldDispatchTranslation = $shouldDispatchTranslation || ($hasTranslationSource && $canRetry && $isPastRetryCooldown);
                }
            }

            $report->setAttribute('translation_pending_fields', $pendingFields);
            $report->setAttribute('display_translations', $displayTranslations);
            $report->setAttribute('translation_processing_fields', $processingFields);
            $report->setAttribute('translation_review_fields', $reviewFields);
            $report->setAttribute('translation_failed_fields', $failedFields);

            if ($shouldDispatchTranslation) {
                try {
                    TranslateCommunityReport::dispatch($report->id, $publicSummary, $displayLocale)
                        ->onConnection('database');
                } catch (\Throwable $exception) {
                    Log::warning('A requested community report translation could not be queued.', [
                        'report_id' => $report->id,
                        'target_locale' => $displayLocale,
                        'exception' => $exception::class,
                    ]);
                }
            }
        }
    }

    private function publicReportFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'category' => ['nullable', 'integer', 'exists:community_categories,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_diff(PoliceReport::COMMUNITY_STATUSES, [PoliceReport::COMMUNITY_STATUS_INVALID]))],
            'locality' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);
    }

    private function applyPublicReportSearch(Builder $query, string $term): Builder
    {
        $like = '%'.$term.'%';

        return $query->where(function (Builder $search) use ($like): void {
            $search->where('public_title', 'like', $like)
                ->orWhere('public_description', 'like', $like)
                ->orWhere('public_location_description', 'like', $like)
                ->orWhereHas('locality', fn (Builder $locality) => $locality->where('name', 'like', $like));
        });
    }

    private function scopeToCitizenMunicipality(Builder $query, ?int $municipalityId): Builder
    {
        return $municipalityId === null
            ? $query->whereRaw('1 = 0')
            : $query->where('municipality_id', $municipalityId);
    }

    private function scopeNationwideOrCitizenMunicipality(Builder $query, ?int $municipalityId): Builder
    {
        return $query->where(function (Builder $local) use ($municipalityId): void {
            $local->whereNull('municipality_id');
            if ($municipalityId !== null) {
                $local->orWhere('municipality_id', $municipalityId);
            }
        });
    }
}
