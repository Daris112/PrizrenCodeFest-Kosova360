<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePoliceInternalNoteRequest;
use App\Http\Requests\StorePoliceReportRequest;
use App\Http\Requests\TrackPoliceReportRequest;
use App\Http\Requests\UpdatePoliceReportStatusRequest;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\PoliceReportAttachment;
use App\Models\PoliceReportUpdate;
use App\Notifications\PoliceReportSubmitted;
use App\Notifications\PoliceReportUpdated;
use App\Notifications\ReportMarkedInvalid;
use App\Services\ReportResponseEmailService;
use App\Support\PoliceReportActionCatalog;
use App\Support\PoliceReportCategories;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PoliceReportController extends Controller
{
    private const INLINE_IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const INLINE_VIDEO_MIME_TYPES = ['video/mp4', 'video/quicktime'];

    private const NEXT_STATUSES = [
        PoliceReport::STATUS_SUBMITTED => [PoliceReport::STATUS_RECEIVED, PoliceReport::STATUS_UNDER_REVIEW],
        PoliceReport::STATUS_RECEIVED => [
            PoliceReport::STATUS_UNDER_REVIEW,
            PoliceReport::STATUS_INFORMATION_REQUESTED,
            PoliceReport::STATUS_REFERRED,
            PoliceReport::STATUS_CLOSED,
        ],
        PoliceReport::STATUS_UNDER_REVIEW => [
            PoliceReport::STATUS_INFORMATION_REQUESTED,
            PoliceReport::STATUS_REFERRED,
            PoliceReport::STATUS_CLOSED,
        ],
        PoliceReport::STATUS_INFORMATION_REQUESTED => [
            PoliceReport::STATUS_UNDER_REVIEW,
            PoliceReport::STATUS_REFERRED,
            PoliceReport::STATUS_CLOSED,
        ],
        PoliceReport::STATUS_REFERRED => [
            PoliceReport::STATUS_UNDER_REVIEW,
            PoliceReport::STATUS_INFORMATION_REQUESTED,
            PoliceReport::STATUS_CLOSED,
        ],
        PoliceReport::STATUS_CLOSED => [],
    ];

    public function create(Request $request): View
    {
        $category = $request->query('category');

        return view('police.reports.create', [
            'categories' => PoliceReport::CATEGORIES,
            'subcategories' => PoliceReportCategories::SUBCATEGORIES,
            'municipalities' => Municipality::query()->active()->orderBy('name_en')->get(),
            'selectedCategory' => in_array($category, PoliceReport::CATEGORIES, true) ? $category : null,
            'initialStep' => $this->initialStep($request),
        ]);
    }

    public function store(StorePoliceReportRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $hasPoliceTranslationConsent = (bool) ($validated['police_translation_consent'] ?? false);
        $isAnonymous = $request->boolean('is_anonymous');
        $trackingCode = $isAnonymous ? Str::upper(Str::random(4)).'-'.Str::upper(Str::random(8)) : null;
        $reference = 'PC-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        $storedPaths = [];

        while (PoliceReport::where('reference', $reference)->exists()) {
            $reference = 'PC-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        }

        try {
            $report = DB::transaction(function () use ($validated, $request, $isAnonymous, $hasPoliceTranslationConsent, $trackingCode, $reference, &$storedPaths): PoliceReport {
                $report = PoliceReport::create([
                    'reference' => $reference,
                    'user_id' => $isAnonymous ? null : $request->user()?->id,
                    'category' => $validated['category'],
                    'subcategory' => $validated['subcategory'] ?? null,
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'incident_date' => $validated['incident_date'] ?? null,
                    'incident_time' => $validated['incident_time'] ?? null,
                    'municipality' => $this->municipalityLabel($this->municipalityId($validated)),
                    'municipality_id' => $this->municipalityId($validated),
                    'location_description' => $validated['location_description'] ?? null,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'additional_context' => $validated['additional_context'] ?? null,
                    'category_details' => $validated['category_details'] ?? null,
                    'status' => PoliceReport::STATUS_SUBMITTED,
                    'police_original_locale' => $validated['source_locale'],
                    'police_ai_translation_consent_at' => $hasPoliceTranslationConsent ? now() : null,
                    'is_anonymous' => $isAnonymous,
                    'anonymous_tracking_hash' => $trackingCode ? Hash::make($trackingCode) : null,
                ]);

                foreach ($request->file('attachments', []) as $file) {
                    $path = $file->store('police-reports/'.$report->reference, 'local');

                    if ($path === false) {
                        throw new \RuntimeException('A police report attachment could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $report->attachments()->create([
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())) ?? 'attachment', 255, ''),
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                foreach ($request->file('videos', []) as $file) {
                    $path = $file->store('police-reports/'.$report->reference, 'local');
                    if ($path === false) {
                        throw new \RuntimeException('A police report video could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: 'application/octet-stream';
                    $report->attachments()->create([
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())) ?? 'video', 255, ''),
                        'mime_type' => $mimeType,
                        'size' => $file->getSize(),
                    ]);
                }

                $report->updates()->create([
                    'new_status' => PoliceReport::STATUS_SUBMITTED,
                    'description' => __('police.timeline.submitted_description'),
                    'is_internal' => false,
                ]);

                if ($report->user) {
                    $report->user->notify(new PoliceReportSubmitted($report));
                }

                return $report;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        $confirmationUrl = route('police.reports.confirmation', ['report' => $report->reference]);
        if ($request->expectsJson()) {
            if ($trackingCode !== null) {
                $request->session()->flash('trackingCode', $trackingCode);
            }

            return response()->json(['redirect' => $confirmationUrl]);
        }

        return redirect()->to($confirmationUrl)->with('trackingCode', $trackingCode);
    }

    public function confirmation(Request $request, string $report): View
    {
        abort_unless(! in_array($request->user()?->role, ['super_admin', 'municipal_admin', 'municipal_staff'], true), 403);
        $policeReport = PoliceReport::where('reference', $report)->firstOrFail();
        abort_unless($policeReport->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);

        if ($policeReport->is_anonymous) {
            $trackingCode = session('trackingCode');
            abort_unless(is_string($trackingCode) && $policeReport->anonymous_tracking_hash !== null
                && Hash::check($trackingCode, $policeReport->anonymous_tracking_hash), 404);
            if (in_array($request->user()?->role, ['police_admin', 'police_staff'], true)) {
                Gate::authorize('view', $policeReport);
            }
        } else {
            Gate::authorize('view', $policeReport);
        }

        return view('police.reports.confirmation', [
            'report' => $policeReport,
            'trackingCode' => session('trackingCode'),
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['citizen', 'police_admin', 'police_staff'], true), 403);
        abort_unless($user->role !== 'police_admin' || $user->municipality !== null, 403);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:32'],
            'category' => ['nullable', 'string', 'in:'.implode(',', PoliceReport::CATEGORIES)],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_diff(PoliceReport::STATUSES, [PoliceReport::STATUS_INVALID]))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);
        $reports = match ($user->role) {
            'police_admin' => PoliceReport::query()->where('report_type', PoliceReport::REPORT_TYPE_POLICE)->forMunicipality($user->municipality),
            'police_staff' => PoliceReport::query()->where('report_type', PoliceReport::REPORT_TYPE_POLICE)->where('assigned_to_user_id', $user->id),
            default => $user->policeReports()->where('report_type', PoliceReport::REPORT_TYPE_POLICE)->where('is_anonymous', false),
        };
        $reports->notInvalidated();
        $reports = $reports
            ->when($filters['reference'] ?? null, fn (Builder $query, string $reference) => $query->where('reference', 'like', '%'.$reference.'%'))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(function (Builder $search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('reference', 'like', $like)->orWhere('title', 'like', $like);
            }))
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn (Builder $query) => $query->oldest(), fn (Builder $query) => $query->latest())
            ->paginate(10)
            ->withQueryString();

        return view('police.reports.index', compact('reports'));
    }

    public function staffIndex(Request $request): View
    {
        $role = $request->user()->role;

        abort_unless(in_array($role, ['police_staff', 'police_admin'], true), 403);
        abort_unless($role !== 'police_admin' || $request->user()->municipality !== null, 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:32'],
            'category' => ['nullable', 'string', 'in:'.implode(',', PoliceReport::CATEGORIES)],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_diff(PoliceReport::STATUSES, [PoliceReport::STATUS_INVALID]))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);
        $reports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
            ->notInvalidated()
            ->when($role === 'police_admin', fn (Builder $query) => $query->forMunicipality($request->user()->municipality))
            ->when($role === 'police_staff', fn (Builder $query) => $query->where('assigned_to_user_id', $request->user()->id))
            ->when($filters['reference'] ?? null, fn (Builder $query, string $reference) => $query->where('reference', 'like', '%'.$reference.'%'))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(function (Builder $search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('reference', 'like', $like)->orWhere('title', 'like', $like);
            }))
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn (Builder $query) => $query->oldest(), fn (Builder $query) => $query->latest())
            ->paginate(20)
            ->withQueryString();

        return view('police.reports.staff-index', compact('reports'));
    }

    public function show(Request $request, PoliceReport $report): View
    {
        abort_unless($request->user()->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        Gate::authorize('view', $report);
        $canManage = $request->user()->can('updateStatus', $report);
        $canViewEnforcementActions = $request->user()->can('viewEnforcementActions', $report);
        $canManageEnforcementActions = $request->user()->can('manageEnforcementActions', $report);
        $actionCatalog = app(PoliceReportActionCatalog::class);
        $enforcementActionsReady = $actionCatalog->isSchemaReady();
        $canTranslate = in_array($request->user()->role, ['police_admin', 'police_staff'], true);
        $canGrantTranslationConsent = ! $report->is_anonymous && (int) $report->user_id === (int) $request->user()->id;
        $canManageTranslationConsent = $canGrantTranslationConsent
            || ($canTranslate && Gate::allows('view', $report));
        $translationLocale = app()->getLocale();
        $supportedLocales = (array) config('police_translation.supported_locales', []);
        $sourceLocaleSupported = in_array($report->police_original_locale, $supportedLocales, true);
        $translationSameLanguage = $sourceLocaleSupported && $report->police_original_locale === $translationLocale;
        $translationSupported = in_array($translationLocale, $supportedLocales, true)
            && $sourceLocaleSupported
            && ! $translationSameLanguage;
        $translationConsented = $report->police_ai_translation_consent_at !== null;
        $translatedFields = [];
        if ($canTranslate && $translationSupported && $translationConsented) {
            $sourceHashes = collect(['title', 'description', 'location_description', 'additional_context'])
                ->filter(fn (string $field): bool => filled($report->{$field}))
                ->mapWithKeys(fn (string $field): array => [$field => hash('sha256', (string) $report->{$field})]);
            $translatedFields = ContentTranslation::query()
                ->where('content_type', 'police_report')->where('content_id', $report->id)
                ->where('target_locale', $translationLocale)->where('provider', 'openai')->where('status', 'approved')
                ->whereIn('field', $sourceHashes->keys())->get()
                ->filter(fn (ContentTranslation $translation): bool => isset($sourceHashes[$translation->field])
                    && hash_equals($sourceHashes[$translation->field], $translation->source_hash)
                    && filled($translation->translated_text))
                ->mapWithKeys(fn (ContentTranslation $translation): array => [$translation->field => $translation->translated_text])
                ->all();

        }

        $report->load([
            'attachments',
            'updates' => fn ($query) => $query
                ->when(! $canManage, fn ($updates) => $updates->where('is_internal', false))
                ->latest(),
            'updates.staffUser',
        ]);
        $enforcementActions = $canViewEnforcementActions && $enforcementActionsReady
            ? $report->actions()->with(['creator', 'histories.changedBy', 'evidence'])->latest()->get()
            : collect();
        $actionStatusOptions = $enforcementActions->mapWithKeys(
            fn ($action): array => [$action->id => $actionCatalog->nextStatuses($action->type, $action->status)],
        );
        $actionSelection = $canManageEnforcementActions
            ? $actionCatalog->selectionFor($report)
            : ['suggested' => null, 'available' => []];

        return view('police.reports.show', [
            'report' => $report,
            'canManage' => $canManage,
            'canViewEnforcementActions' => $canViewEnforcementActions,
            'canManageEnforcementActions' => $canManageEnforcementActions,
            'enforcementActionsReady' => $enforcementActionsReady,
            'enforcementActions' => $enforcementActions,
            'actionCatalog' => $actionCatalog,
            'actionStatusOptions' => $actionStatusOptions,
            'actionSelection' => $actionSelection,
            'canInvalidate' => $request->user()->can('invalidatePolice', $report),
            'canTranslate' => $canTranslate,
            'canGrantTranslationConsent' => $canGrantTranslationConsent,
            'canManageTranslationConsent' => $canManageTranslationConsent,
            'translationLocale' => $translationLocale,
            'translationSupported' => $translationSupported,
            'translationSameLanguage' => $translationSameLanguage,
            'translationConsented' => $translationConsented,
            'translatedFields' => $translatedFields,
            'translatorConfigured' => $canTranslate && (bool) config('police_translation.enabled')
                && (bool) config('police_translation.openai_enabled'),
            'nextStatuses' => self::NEXT_STATUSES[$report->status] ?? [],
        ]);
    }

    public function invalidatedIndex(Request $request): View
    {
        abort_unless($request->user()->role === 'police_admin', 403);
        abort_unless($request->user()->municipality !== null, 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:32'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $reports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
            ->invalidated()
            ->forMunicipality($request->user()->municipality)
            ->when($filters['reference'] ?? null, fn (Builder $query, string $reference) => $query->where('reference', 'like', '%'.$reference.'%'))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(function (Builder $search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('reference', 'like', $like)->orWhere('title', 'like', $like);
            }))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('updated_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('updated_at', '<=', $date))
            ->with(['updates' => fn ($query) => $query->where('action', 'invalid')->latest('id')])
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('police.reports.invalidated-index', compact('reports', 'filters'));
    }

    public function invalidatedShow(Request $request, PoliceReport $report): View
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_unless($report->status === PoliceReport::STATUS_INVALID, 404);
        Gate::authorize('invalidatePolice', $report);

        $report->load([
            'user',
            'updates' => fn ($query) => $query->with('staffUser')->latest(),
        ]);

        return view('police.reports.invalidated-show', compact('report'));
    }

    public function trackForm(): View
    {
        return view('police.reports.track');
    }

    public function track(TrackPoliceReportRequest $request): View
    {
        abort_unless(! in_array($request->user()?->role, ['super_admin', 'municipal_admin', 'municipal_staff'], true), 403);
        $report = PoliceReport::where('reference', Str::upper($request->validated('reference')))
            ->where('is_anonymous', true)
            ->where('status', '!=', PoliceReport::STATUS_INVALID)
            ->first();

        if (! $report || ! $report->anonymous_tracking_hash
            || ! Hash::check($request->validated('tracking_code'), $report->anonymous_tracking_hash)) {
            throw ValidationException::withMessages([
                'tracking_code' => __('police.tracking.invalid_credentials'),
            ]);
        }

        $report->load([
            'updates' => fn ($query) => $query->where('is_internal', false)->latest(),
        ]);

        return view('police.reports.track-result', compact('report'));
    }

    public function grantAnonymousTranslationConsent(TrackPoliceReportRequest $request): RedirectResponse
    {
        $request->validate(
            ['accept_translation_consent' => ['required', 'accepted']],
            ['accept_translation_consent.accepted' => __('police.translation.consent_grant_required')],
        );

        DB::transaction(function () use ($request): void {
            $report = PoliceReport::query()
                ->where('reference', Str::upper($request->validated('reference')))
                ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
                ->where('is_anonymous', true)
                ->lockForUpdate()
                ->first();

            if ($report === null || ! $report->anonymous_tracking_hash
                || $report->status === PoliceReport::STATUS_INVALID
                || ! Hash::check($request->validated('tracking_code'), $report->anonymous_tracking_hash)) {
                throw ValidationException::withMessages([
                    'tracking_code' => __('police.tracking.invalid_credentials'),
                ]);
            }

            if ($report->police_ai_translation_consent_at === null) {
                $report->forceFill(['police_ai_translation_consent_at' => now()])->save();
            }
        });

        return redirect()->route('police.reports.track')->with('success', __('police.translation.consent_granted'));
    }

    public function revokeAnonymousTranslationConsent(TrackPoliceReportRequest $request): RedirectResponse
    {
        $request->validate(
            ['confirm_revocation' => ['required', 'accepted']],
            ['confirm_revocation.accepted' => __('police.translation.confirm_revocation_required')],
        );

        DB::transaction(function () use ($request): void {
            $report = PoliceReport::query()
                ->where('reference', Str::upper($request->validated('reference')))
                ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
                ->where('is_anonymous', true)
                ->lockForUpdate()
                ->first();

            if ($report === null || ! $report->anonymous_tracking_hash
                || $report->status === PoliceReport::STATUS_INVALID
                || ! Hash::check($request->validated('tracking_code'), $report->anonymous_tracking_hash)) {
                throw ValidationException::withMessages([
                    'tracking_code' => __('police.tracking.invalid_credentials'),
                ]);
            }

            $report->forceFill(['police_ai_translation_consent_at' => null])->save();
        });

        return redirect()->route('police.reports.track')->with('success', __('police.translation.consent_revoked'));
    }

    public function downloadAttachment(PoliceReport $report, PoliceReportAttachment $attachment): StreamedResponse
    {
        abort_unless(auth()->user()?->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        Gate::authorize('view', $report);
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
        abort_unless(auth()->user()?->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        Gate::authorize('view', $report);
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

    public function updateStatus(UpdatePoliceReportStatusRequest $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($request->user()->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        $status = $request->validated('status');

        $response = DB::transaction(function () use ($request, $report, $status): PoliceReportUpdate {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('updateStatus', $lockedReport);

            if (! in_array($status, self::NEXT_STATUSES[$lockedReport->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => __('police.staff.invalid_transition'),
                ]);
            }

            $previousStatus = $lockedReport->status;
            $lockedReport->update(['status' => $status]);
            $response = $lockedReport->updates()->create([
                'previous_status' => $previousStatus,
                'new_status' => $status,
                'description' => $request->validated('description'),
                'staff_user_id' => $request->user()->id,
                'is_internal' => false,
            ]);

            if ($lockedReport->user) {
                $lockedReport->user->notify(new PoliceReportUpdated($lockedReport, $status));
            }

            return $response;
        });

        app(ReportResponseEmailService::class)->queueFor($response);

        return back()->with('success', __('police.staff.status_saved'));
    }

    public function invalidate(Request $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        Gate::authorize('invalidatePolice', $report);
        if ($report->status === PoliceReport::STATUS_INVALID) {
            return redirect()->route('police.staff.reports.invalidated.show', $report)
                ->with('info', __('report_moderation.already_invalidated'));
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_invalidation' => ['accepted'],
        ]);

        $alreadyInvalidated = false;
        $invalidatedReport = DB::transaction(function () use ($request, $report, $data, &$alreadyInvalidated): PoliceReport {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('invalidatePolice', $lockedReport);
            abort_unless($lockedReport->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
            if ($lockedReport->status === PoliceReport::STATUS_INVALID) {
                $alreadyInvalidated = true;

                return $lockedReport;
            }

            $previousStatus = $lockedReport->status;
            $lockedReport->update(['status' => PoliceReport::STATUS_INVALID]);
            $lockedReport->updates()->create([
                'previous_status' => $previousStatus,
                'new_status' => PoliceReport::STATUS_INVALID,
                'description' => $data['reason'],
                'staff_user_id' => $request->user()->id,
                'is_internal' => false,
                'action' => 'invalid',
            ]);

            return $lockedReport->load('user');
        });

        if ($alreadyInvalidated) {
            return redirect()->route('police.staff.reports.invalidated.show', $invalidatedReport)
                ->with('info', __('report_moderation.already_invalidated'));
        }

        $invalidatedReport->user?->notify(new ReportMarkedInvalid($invalidatedReport, $data['reason']));

        return redirect()->route('police.staff.reports.invalidated.show', $invalidatedReport)->with('success', __('report_moderation.invalidated'));
    }

    public function restoreValidity(Request $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        Gate::authorize('invalidatePolice', $report);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_restoration' => ['accepted'],
        ]);

        DB::transaction(function () use ($request, $report, $data): void {
            $lockedReport = PoliceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('invalidatePolice', $lockedReport);
            abort_unless($lockedReport->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
            abort_unless($lockedReport->status === PoliceReport::STATUS_INVALID, 409);
            $invalidation = $lockedReport->updates()->where('action', 'invalid')->latest('id')->first();
            abort_unless($invalidation?->previous_status !== null, 409);

            $restoredStatus = $invalidation->previous_status;
            $lockedReport->update(['status' => $restoredStatus]);
            $lockedReport->updates()->create([
                'previous_status' => PoliceReport::STATUS_INVALID,
                'new_status' => $restoredStatus,
                'description' => $data['reason'],
                'staff_user_id' => $request->user()->id,
                'is_internal' => false,
                'action' => 'validity_restored',
            ]);
        });

        return redirect()->route('police.reports.show', $report)->with('success', __('report_moderation.restored'));
    }

    public function storeInternalNote(StorePoliceInternalNoteRequest $request, PoliceReport $report): RedirectResponse
    {
        abort_unless($request->user()->role !== 'super_admin', 403);
        abort_unless($report->report_type === PoliceReport::REPORT_TYPE_POLICE, 404);
        abort_if($report->status === PoliceReport::STATUS_INVALID, 404);
        $report->updates()->create([
            'description' => $request->validated('description'),
            'staff_user_id' => $request->user()->id,
            'is_internal' => true,
        ]);

        return back()->with('success', __('police.staff.note_saved'));
    }

    private function initialStep(Request $request): int
    {
        if ($request->session()->has('errors')) {
            $fields = array_keys($request->session()->get('errors')->getBag('default')->messages());

            if (count(array_filter($fields, fn (string $field): bool => str_starts_with($field, 'attachments') || str_starts_with($field, 'videos'))) > 0) {
                return 3;
            }

            if (array_intersect($fields, ['confirm_accuracy', 'is_anonymous'])) {
                return 4;
            }

            if (array_intersect($fields, ['category'])) {
                return 1;
            }

            if (count($fields) > 0) {
                return 2;
            }
        }

        return 1;
    }

    /** @param array<string, mixed> $validated */
    private function municipalityId(array $validated): ?int
    {
        if (isset($validated['municipality_id'])) {
            return (int) $validated['municipality_id'];
        }

        $label = trim((string) ($validated['municipality'] ?? ''));
        if ($label === '') {
            return null;
        }

        $normalized = mb_strtolower($label);

        return Municipality::query()->active()
            ->get(SupportedLocale::localizedNameColumns('municipalities', ['id', 'code']))
            ->first(fn (Municipality $municipality): bool => collect([
                $municipality->code,
                $municipality->name_sq,
                $municipality->name_sr,
                $municipality->name_en,
            ])->contains(fn (?string $name): bool => $name !== null && mb_strtolower(trim($name)) === $normalized))
            ?->id;
    }

    private function municipalityLabel(?int $municipalityId): ?string
    {
        return $municipalityId === null
            ? null
            : Municipality::query()->active()->find($municipalityId)?->nameFor(app()->getLocale());
    }
}
