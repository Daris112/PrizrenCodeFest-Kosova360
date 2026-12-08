<?php

namespace App\Http\Controllers;

use App\Models\CommunityCategory;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class CommunityMapController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'municipality_id' => ['nullable', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
        ]);

        $user = $request->user();
        $isSuperAdmin = $user->role === 'super_admin';
        $municipalityId = $isSuperAdmin ? ($validated['municipality_id'] ?? null) : $user->municipality_id;
        $municipality = $municipalityId === null
            ? null
            : Municipality::query()->active()->find($municipalityId);

        return view('community.map', [
            'municipality' => $municipality,
            'municipalities' => $isSuperAdmin ? Municipality::query()->active()->orderBy('name_en')->get() : collect(),
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'isSuperAdmin' => $isSuperAdmin,
            'needsMunicipality' => ! $isSuperAdmin && $municipality === null,
            'mapCenter' => $municipality ? config('municipality-map-centers.'.$municipality->code) : null,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'municipality_id' => ['nullable', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'category' => ['nullable', 'integer', Rule::exists('community_categories', 'id')->where('is_active', true)],
            'north' => ['nullable', 'numeric', 'between:-90,90'],
            'south' => ['nullable', 'numeric', 'between:-90,90'],
            'east' => ['nullable', 'numeric', 'between:-180,180'],
            'west' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $boundsProvided = collect(['north', 'south', 'east', 'west'])
            ->contains(fn (string $key): bool => array_key_exists($key, $validated));
        abort_if($boundsProvided && collect(['north', 'south', 'east', 'west'])->contains(fn (string $key): bool => ! array_key_exists($key, $validated)), 422);

        if ($boundsProvided) {
            abort_if((float) $validated['south'] > (float) $validated['north'], 422);
            abort_if((float) $validated['west'] > (float) $validated['east'], 422);
        }

        $user = $request->user();
        $municipalityId = $user->role === 'super_admin'
            ? ($validated['municipality_id'] ?? null)
            : $user->municipality_id;
        abort_if($municipalityId === null, 403, __('community.map.assignment_required'));

        $municipality = Municipality::query()->active()->find($municipalityId);
        abort_if($municipality === null, 403, __('community.map.assignment_required'));

        $query = PoliceReport::query()
            ->select([
                'id',
                'reference',
                'user_id',
                'municipality_id',
                'municipality_locality_id',
                'community_category_id',
                'community_original_locale',
                'latitude',
                'longitude',
                'public_title',
                'public_description',
                'public_location_description',
                'public_approved_at',
                'status',
            ])
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('status', '!=', PoliceReport::COMMUNITY_STATUS_INVALID)
            ->where('municipality_id', $municipality->id)
            ->where('is_public', true)
            ->whereNotNull('public_approved_at')
            ->whereNotNull('public_title')
            ->whereNotNull('public_description')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->when($validated['category'] ?? null, fn (Builder $builder, int $categoryId) => $builder->where('community_category_id', $categoryId))
            ->when($boundsProvided, function (Builder $builder) use ($validated): void {
                $builder->whereBetween('latitude', [(float) $validated['south'], (float) $validated['north']])
                    ->whereBetween('longitude', [(float) $validated['west'], (float) $validated['east']]);
            })
            ->with([
                'locality:id,name',
                'communityCategory' => fn ($query) => $query->select(SupportedLocale::localizedNameColumns('community_categories', ['id', 'slug'])),
            ])
            ->latest('public_approved_at')
            ->limit(501);

        $reports = $query->get();
        $truncated = $reports->count() > 500;
        $displayLocale = SupportedLocale::normalize(app()->getLocale()) ?? 'en';
        $translations = ContentTranslation::query()
            ->where('content_type', 'community_report')
            ->whereIn('content_id', $reports->pluck('id'))
            ->whereIn('field', ['public_title', 'public_description'])
            ->whereIn('target_locale', SupportedLocale::storageAliases($displayLocale))
            ->get(['content_id', 'field', 'source_hash', 'generated_translation', 'translated_text', 'status'])
            ->groupBy(fn (ContentTranslation $translation): string => $translation->content_id.'|'.$translation->field);

        $canSeeExactCoordinates = in_array($user->role, ['municipal_admin', 'municipal_staff'], true);
        $items = $reports->take(500)->map(function (PoliceReport $report) use ($user, $canSeeExactCoordinates, $translations, $displayLocale): array {
            $isSubmitter = $report->user_id === $user->id;
            $latitude = (float) $report->latitude;
            $longitude = (float) $report->longitude;
            if (! $canSeeExactCoordinates && ! $isSubmitter) {
                $latitude = round($latitude, 3);
                $longitude = round($longitude, 3);
            }

            $translatedTitle = $this->translatedPublicField($report, 'public_title', $translations);
            $translatedDescription = $this->translatedPublicField($report, 'public_description', $translations);
            $hasSavedTranslation = $translatedTitle !== null || $translatedDescription !== null;
            $hasOriginalText = $translatedTitle === null || $translatedDescription === null;
            $translationNotices = [];
            if ($hasSavedTranslation) {
                $translationNotices[] = __('language_intelligence.translated').' · '.strtoupper(app()->getLocale());
            }
            $hasTranslationAwaitingReview = collect(['public_title', 'public_description'])->contains(
                fn (string $field): bool => $translations->get($report->id.'|'.$field, collect())
                    ->contains(fn (ContentTranslation $translation): bool => $translation->status === 'needs_review'),
            );
            if ($hasTranslationAwaitingReview) {
                $translationNotices[] = __('language_intelligence.awaiting_review');
            }
            $sourceLocale = SupportedLocale::normalize($report->community_original_locale);
            if ($hasOriginalText && ($sourceLocale === null || $sourceLocale !== $displayLocale)) {
                $translationNotices[] = $sourceLocale === null
                    ? __('community_ui.original_content_unknown')
                    : __('community_ui.original_content', ['locale' => strtoupper($sourceLocale)]);
            }

            return [
                'id' => $report->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'title' => $translatedTitle ?? $report->public_title,
                'description' => str($translatedDescription ?? $report->public_description)->stripTags()->squish()->limit(240)->toString(),
                'translation_notices' => $translationNotices,
                'category' => $report->communityCategory?->nameFor(app()->getLocale()) ?? __('smart.community_issue'),
                'category_slug' => $report->communityCategory?->slug ?? 'community-issue',
                'locality' => $report->locality?->name,
                'location' => $report->public_location_description,
                'status' => __('community.status.'.$report->status),
                'published_at' => $report->public_approved_at?->translatedFormat('M j, Y'),
                'url' => route('community.public-report', $report->reference),
            ];
        })->values();

        return response()->json([
            'municipality' => $municipality->nameFor(app()->getLocale()),
            'items' => $items,
            'truncated' => $truncated,
        ])->header('Cache-Control', 'private, no-store');
    }

    /** @param Collection<string, Collection<int, ContentTranslation>> $translations */
    private function translatedPublicField(PoliceReport $report, string $field, Collection $translations): ?string
    {
        $sourceText = (string) $report->{$field};
        $sourceHash = hash('sha256', $sourceText);
        $translation = $translations->get($report->id.'|'.$field, collect())
            ->first(fn (ContentTranslation $candidate): bool => hash_equals((string) $candidate->source_hash, $sourceHash));

        if ($translation?->status === 'approved' && filled($translation->translated_text)) {
            return $translation->translated_text;
        }

        if ($translation?->status === 'needs_review' && filled($translation->generated_translation)) {
            return $translation->generated_translation;
        }

        return null;
    }
}
