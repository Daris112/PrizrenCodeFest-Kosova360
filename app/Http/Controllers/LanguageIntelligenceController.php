<?php

namespace App\Http\Controllers;

use App\Models\ContentTranslation;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Models\TranslationGlossaryTerm;
use App\Services\ReportResponseEmailService;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguageIntelligenceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeMunicipalReviewer($request);
        $filters = $request->validate([
            'source_locale' => ['nullable', 'in:'.implode(',', SupportedLocale::CODES)],
            'target_locale' => ['nullable', 'in:'.implode(',', SupportedLocale::CODES)],
            'status' => ['nullable', 'in:needs_review,failed,approved'],
        ]);
        $municipalityId = $request->user()->municipality_id;
        $translations = ContentTranslation::query()
            ->where(function ($query) use ($municipalityId): void {
                $query->where(function ($reports) use ($municipalityId): void {
                    $reports->where('content_type', 'community_report')->whereIn('content_id', PoliceReport::query()
                        ->select('id')->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                        ->where('municipality_id', $municipalityId));
                })->orWhere(function ($responses) use ($municipalityId): void {
                    $responses->where('content_type', 'community_response')->whereIn('content_id', PoliceReportUpdate::query()
                        ->select('police_report_updates.id')->where('is_internal', false)->where('action', 'status')
                        ->whereHas('policeReport', fn ($report) => $report->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                            ->where('municipality_id', $municipalityId)));
                });
            })
            ->whereIn('status', ['needs_review', 'failed', 'approved'])
            ->when($filters['source_locale'] ?? null, fn ($query, string $locale) => $query->where('source_locale', $locale))
            ->when($filters['target_locale'] ?? null, fn ($query, string $locale) => $query->where('target_locale', $locale))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->with('reviewer')->latest()->paginate(20)->withQueryString();
        $reportIds = $translations->where('content_type', 'community_report')->pluck('content_id');
        $responseIds = $translations->where('content_type', 'community_response')->pluck('content_id');
        $reports = PoliceReport::query()->whereIn('id', $reportIds)->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('municipality_id', $municipalityId)->get()->keyBy('id');
        $responses = PoliceReportUpdate::query()->whereIn('id', $responseIds)->where('is_internal', false)->where('action', 'status')
            ->whereHas('policeReport', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->where('municipality_id', $municipalityId))
            ->with('policeReport')->get()->keyBy('id');

        $glossaryTerms = TranslationGlossaryTerm::query()->orderBy('source_locale')->orderBy('target_locale')->orderBy('source_term')->get();

        $languages = SupportedLocale::profiles();

        return view('community.admin.translations', compact('translations', 'reports', 'responses', 'glossaryTerms', 'languages', 'filters'));
    }

    public function storeGlossaryTerm(Request $request): RedirectResponse
    {
        $this->authorizeMunicipalReviewer($request);
        abort_unless($request->user()->role === 'municipal_admin', 403);
        $data = $request->validate([
            'source_locale' => ['required', 'in:'.implode(',', SupportedLocale::CODES)],
            'target_locale' => ['required', 'in:'.implode(',', SupportedLocale::CODES), 'different:source_locale'],
            'source_term' => ['required', 'string', 'max:160'],
            'translated_term' => ['required', 'string', 'max:160'],
        ]);
        TranslationGlossaryTerm::query()->updateOrCreate(
            ['source_locale' => $data['source_locale'], 'target_locale' => $data['target_locale'], 'source_term' => trim($data['source_term'])],
            ['translated_term' => trim($data['translated_term']), 'is_active' => true, 'created_by' => $request->user()->id],
        );

        return back()->with('success', __('language_intelligence.glossary_saved'));
    }

    public function toggleGlossaryTerm(Request $request, TranslationGlossaryTerm $term): RedirectResponse
    {
        $this->authorizeMunicipalReviewer($request);
        abort_unless($request->user()->role === 'municipal_admin', 403);
        $term->update(['is_active' => ! $term->is_active]);

        return back()->with('success', __('language_intelligence.glossary_saved'));
    }

    public function approve(Request $request, ContentTranslation $translation): RedirectResponse
    {
        $this->authorizeMunicipalReviewer($request);
        $data = $request->validate(['translated_text' => ['required', 'string', 'max:20000']]);
        if ($translation->content_type === 'community_report') {
            $report = PoliceReport::query()->whereKey($translation->content_id)
                ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                ->where('municipality_id', $request->user()->municipality_id)->firstOrFail();
            $source = match ($translation->field) {
                'title' => $report->title,
                'description' => $report->description,
                'public_title' => $report->is_public && $report->public_approved_at !== null ? $report->public_title : null,
                'public_description' => $report->is_public && $report->public_approved_at !== null ? $report->public_description : null,
                default => null,
            };
            $response = null;
        } elseif ($translation->content_type === 'community_response') {
            $response = PoliceReportUpdate::query()->whereKey($translation->content_id)->where('is_internal', false)->where('action', 'status')
                ->whereHas('policeReport', fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                    ->where('municipality_id', $request->user()->municipality_id))
                ->firstOrFail();
            $source = $translation->field === 'response' ? $response->description : null;
            $report = null;
        } else {
            abort(404);
        }
        abort_unless($source !== null && hash_equals($translation->source_hash, hash('sha256', $source)), 409);

        $translation->update([
            'translated_text' => trim($data['translated_text']), 'status' => 'approved',
            'reviewer_id' => $request->user()->id, 'approved_at' => now(), 'error_code' => null,
        ]);
        if ($response) {
            app(ReportResponseEmailService::class)->queueFor($response);
        }

        return back()->with('success', __('language_intelligence.review_saved'));
    }

    private function authorizeMunicipalReviewer(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['municipal_admin', 'municipal_staff'], true), 403);
        abort_unless($request->user()->municipality_id !== null, 403);
    }
}
