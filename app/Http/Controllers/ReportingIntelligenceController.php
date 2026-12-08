<?php

namespace App\Http\Controllers;

use App\Models\Municipality;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiRequest;
use App\Services\Analytics\ReportingAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class ReportingIntelligenceController extends Controller
{
    public function municipality(Request $request, ReportingAnalyticsService $analytics): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['municipal_admin', 'municipal_staff', 'police_admin'], true), 403);
        abort_unless($user->municipality_id !== null, 403);
        $municipality = Municipality::query()->active()->findOrFail($user->municipality_id);
        $period = $this->period($request);
        $scope = $user->role === 'police_admin' ? 'police' : 'community';

        return view('analytics.municipality', [
            'municipality' => $municipality,
            'metrics' => $analytics->municipality($municipality, $period['from'], $period['to'], $scope),
            'scope' => $scope,
            'period' => $period,
        ]);
    }

    public function national(Request $request, ReportingAnalyticsService $analytics): View
    {
        abort_unless($request->user()?->role === 'super_admin', 403);
        $period = $this->period($request);

        return view('analytics.national', [
            'metrics' => $analytics->national($period['from'], $period['to']),
            'period' => $period,
        ]);
    }

    public function municipalityProfile(Request $request, Municipality $municipality, ReportingAnalyticsService $analytics): View
    {
        abort_unless($request->user()?->role === 'super_admin', 403);
        abort_unless($municipality->is_active, 404);
        $period = $this->period($request);

        return view('analytics.profile', [
            'municipality' => $municipality,
            'metrics' => $analytics->municipality($municipality, $period['from'], $period['to'], 'all'),
            'scope' => 'all',
            'period' => $period,
        ]);
    }

    public function export(Request $request, ReportingAnalyticsService $analytics): mixed
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['municipal_admin', 'municipal_staff', 'police_admin', 'super_admin'], true), 403);
        $period = $this->period($request);
        $national = $user->role === 'super_admin' && ! $request->filled('municipality_id');
        $scope = $user->role === 'super_admin' ? 'all' : ($user->role === 'police_admin' ? 'police' : 'community');
        abort_unless($national || $user->municipality_id !== null, 403);
        $municipalityId = $user->role === 'super_admin' ? $request->integer('municipality_id') : $user->municipality_id;
        $municipality = $national ? null : Municipality::query()->active()->findOrFail($municipalityId);
        $metrics = $national
            ? $analytics->national($period['from'], $period['to'])
            : $analytics->municipality($municipality, $period['from'], $period['to'], $user->role === 'super_admin' ? 'all' : $scope);
        $insightKey = 'analytics:insight:'.$scope.':'.($municipality?->id ?? 'national').':'.app()->getLocale().':'.sha1(json_encode($metrics));
        $cachedInsight = Cache::get($insightKey);
        $aiInsight = is_array($cachedInsight) ? ($cachedInsight['summary'] ?? null) : null;
        $aiGeneratedAt = is_array($cachedInsight) ? ($cachedInsight['generated_at'] ?? null) : null;

        return Pdf::loadView('analytics.pdf', compact('metrics', 'municipality', 'national', 'period', 'scope', 'aiInsight', 'aiGeneratedAt'))
            ->setPaper('a4', 'landscape')
            ->download('kosova360-intelligence-'.$period['from'].'-'.$period['to'].'.pdf');
    }

    public function insights(Request $request, ReportingAnalyticsService $analytics, AiAuthorizationService $authorization, AiGateway $gateway): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['municipal_admin', 'municipal_staff', 'police_admin', 'super_admin'], true), 403);
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
            'model' => ['prohibited'],
        ]);
        abort_if(now()->parse($validated['from'])->diffInDays(now()->parse($validated['to'])) > 365, 422);
        abort_if(isset($validated['municipality_id']) && $user->role !== 'super_admin', 403);
        if (! config('ai.enabled') || ! filled(config('ai.openai.api_key'))) {
            return response()->json(['message' => __('analytics.ai_error')], 503);
        }
        try {
            $payload = $authorization->forReportingInsights(
                $validated['from'],
                $validated['to'],
                isset($validated['municipality_id']) ? (int) $validated['municipality_id'] : null,
            );
        } catch (AiProviderException $exception) {
            if ($exception->category === AiFailureCategory::PolicyDenied) {
                abort(403);
            }
            if ($exception->category === AiFailureCategory::InsufficientData) {
                return response()->json([
                    'insight' => __('analytics.insight_unavailable'),
                    'generated_at' => now()->toIso8601String(),
                ]);
            }

            return response()->json(['message' => __('analytics.ai_error')], 503);
        }

        $scope = $payload->metadata()['scope'] ?? null;
        abort_unless(is_string($scope) && in_array($scope, ['all', 'community', 'police'], true), 503);
        $scopeId = $payload->authorization()->municipalityId() ?? 'national';
        $metrics = $scopeId === 'national'
            ? $analytics->national($validated['from'], $validated['to'])
            : $analytics->municipality(Municipality::query()->active()->findOrFail($scopeId), $validated['from'], $validated['to'], $scope);
        $cacheKey = 'analytics:insight:'.$scope.':'.$scopeId.':'.app()->getLocale().':'.sha1(json_encode($metrics));
        $cachedInsight = Cache::get($cacheKey);
        if (is_array($cachedInsight)) {
            return response()->json(['insight' => $cachedInsight['summary'], 'generated_at' => $cachedInsight['generated_at']]);
        }

        $lock = Cache::lock($cacheKey.':generation-lock', 90);
        if (! $lock->get()) {
            $cachedInsight = Cache::get($cacheKey);
            if (is_array($cachedInsight)) {
                return response()->json(['insight' => $cachedInsight['summary'], 'generated_at' => $cachedInsight['generated_at']]);
            }

            return response()->json(['message' => __('analytics.ai_error')], 429);
        }

        try {
            $dailyLimit = max(1, (int) config('ai.limits.daily_requests', 100));
            $available = RateLimiter::attempt('analytics-ai:'.$user->id.':'.today()->toDateString(), $dailyLimit, static fn (): bool => true, (int) max(1, now()->endOfDay()->diffInSeconds(now())));
            abort_unless($available, 429, __('analytics.ai_error'));

            $response = $gateway->generate(new AiRequest($payload));
            $summary = $response->structuredContent['summary'] ?? null;
            if (! is_string($summary)) {
                throw new AiProviderException(AiFailureCategory::InvalidResponse);
            }
            $summary = trim(strip_tags($summary));
            if ($summary === '' || mb_strlen($summary) > 2000) {
                throw new AiProviderException(AiFailureCategory::InvalidResponse);
            }
            $insight = ['summary' => $summary, 'generated_at' => now()->toIso8601String()];
            Cache::put($cacheKey, $insight, now()->addHours(6));
        } catch (AiProviderException $exception) {
            return response()->json(['message' => __('analytics.ai_error')],
                $exception->category === AiFailureCategory::RateLimited ? 429 : 503);
        } finally {
            $lock->release();
        }

        return response()->json(['insight' => $insight['summary'], 'generated_at' => $insight['generated_at']]);
    }

    /** @return array{from: string, to: string} */
    private function period(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $to = $validated['to'] ?? today()->toDateString();
        $from = $validated['from'] ?? today()->subDays(29)->toDateString();
        abort_if(now()->parse($from)->diffInDays(now()->parse($to)) > 365, 422);

        return compact('from', 'to');
    }
}
