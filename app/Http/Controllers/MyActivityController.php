<?php

namespace App\Http\Controllers;

use App\Models\CommunityProjectProposal;
use App\Models\ContentTranslation;
use App\Models\PoliceReport;
use App\Services\CivicRewardsService;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class MyActivityController extends Controller
{
    public function __invoke(Request $request, CivicRewardsService $rewards): View
    {
        $user = $request->user();
        $communityReports = PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->notInvalidated()
            ->where('user_id', $user->id)
            ->with(['municipalityRecord', 'communityCategory'])
            ->latest()->limit(10)->get();
        $displayLocale = SupportedLocale::normalize(app()->getLocale()) ?? 'en';
        $translations = ContentTranslation::query()
            ->where('content_type', 'community_report')
            ->whereIn('content_id', $communityReports->modelKeys())
            ->where('field', 'title')
            ->whereIn('target_locale', SupportedLocale::storageAliases($displayLocale))
            ->get()->keyBy('content_id');
        foreach ($communityReports as $report) {
            $translation = $translations->get($report->id);
            $isCurrentTranslation = $translation !== null
                && hash_equals($translation->source_hash, hash('sha256', $report->title));
            $hasDisplayTranslation = $isCurrentTranslation && in_array($translation->status, ['approved', 'needs_review'], true)
                && filled($translation->status === 'approved' ? $translation->translated_text : $translation->generated_translation);
            $report->setAttribute('display_title', $hasDisplayTranslation
                ? ($translation->status === 'approved' ? $translation->translated_text : $translation->generated_translation)
                : $report->title);
            $report->setAttribute('translation_available', $hasDisplayTranslation);
            $report->setAttribute('translation_processing', $isCurrentTranslation && $translation->status === 'processing');
            $report->setAttribute('translation_awaiting_review', $isCurrentTranslation && $translation->status === 'needs_review');
        }

        return view('activity.index', [
            'policeReports' => $user->role === 'citizen' ? $user->policeReports()
                ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
                ->notInvalidated()
                ->where('is_anonymous', false)
                ->with(['updates' => fn ($query) => $query->where('is_internal', false)->latest()])
                ->latest()->limit(10)->get() : collect(),
            'communityReports' => $communityReports,
            'projects' => CommunityProjectProposal::query()
                ->where('proposer_user_id', $user->id)
                ->with(['municipality', 'statusHistory' => fn ($query) => $query->whereNotNull('public_message')->latest()])
                ->latest()->limit(10)->get(),
            'registrations' => $user->volunteerRegistrations()
                ->with(['activity.municipality', 'attendance'])
                ->latest('registered_at')->limit(10)->get(),
            'civicImpact' => $user->role === 'citizen' ? $rewards->impactSummary($user) : null,
        ]);
    }

    public function sendPasswordReset(Request $request): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $request->user()->email]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', __('my_activity.password_reset_sent'))
            : back()->withErrors(['password' => __('my_activity.password_reset_error')]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'citizen', 403);

        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);
        $request->session()->regenerate();

        return back()->with('success', __('my_activity.account_updated'));
    }
}
