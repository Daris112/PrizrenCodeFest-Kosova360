<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssistantDraftHandoffRequest;
use App\Http\Requests\AssistantMessageRequest;
use App\Models\CommunityCategory;
use App\Models\Municipality;
use App\Services\AI\AssistantPrivacyGuard;
use App\Services\AI\AssistantProviderException;
use App\Services\AI\UnifiedAssistantService;
use App\Support\CommunityReportCategories;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class IntelligenceController extends Controller
{
    private const SESSION_KEY = 'police_connect_intelligence';

    public function index(Request $request): View
    {
        $conversation = $this->conversation($request);
        $categories = CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn (CommunityCategory $category): array => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => $category->nameFor(app()->getLocale()),
                'subcategories' => collect(CommunityReportCategories::subcategories($category->slug))
                    ->map(fn (string $key): array => ['key' => $key, 'name' => __('community_report.subcategories.'.$key)])
                    ->values()->all(),
                'detail_fields' => CommunityReportCategories::detailFields($category->slug),
            ])->values()->all();
        $municipalities = Municipality::query()->active()->orderBy('name_en')->get()
            ->map(fn (Municipality $municipality): array => ['id' => $municipality->id, 'name' => $municipality->nameFor(app()->getLocale())])
            ->values()->all();

        return view('intelligence.index', [
            'messages' => $conversation['messages'],
            'categories' => $categories,
            'municipalities' => $municipalities,
            'defaultMunicipality' => $request->user()?->role === 'citizen' ? $request->user()->municipality_id : null,
            'available' => (bool) config('ai.enabled') && config('ai.provider') === 'openai'
                && filled(config('ai.openai.api_key'))
                && in_array('civic_assistant_chat', config('ai.gateway.enabled_operations', []), true)
                && config('ai.quota_ledger_provisioned', false) === true
                && config('ai.quota_rollback_risk_accepted', false) === true,
        ]);
    }

    public function send(
        AssistantMessageRequest $request,
        AssistantPrivacyGuard $privacyGuard,
        UnifiedAssistantService $assistant,
    ): JsonResponse {
        $conversation = $this->conversation($request);
        $message = trim($request->validated('message'));

        if ($privacyGuard->isPoliceOrEmergencyContent($message)) {
            $this->append($request, $conversation, __('intelligence.private_message_placeholder'), 'user');
            $response = [
                'success' => true,
                'message' => __('intelligence.police_guidance'),
                'kind' => 'police_guidance',
                'draft' => null,
                'links' => [
                    ['label' => __('intelligence.police_services'), 'url' => route('police.index')],
                    ['label' => __('intelligence.secure_police_form'), 'url' => route('police.reports.create')],
                ],
            ];
            $this->append($request, $conversation, $response['message'], 'assistant');

            return response()->json($response);
        }

        if ($privacyGuard->containsPersonalContactOrPlate($message)) {
            $this->append($request, $conversation, __('intelligence.private_message_placeholder'), 'user');
            $response = ['success' => true, 'message' => __('intelligence.personal_data_guidance'), 'kind' => 'privacy_guidance', 'draft' => null];
            $this->append($request, $conversation, $response['message'], 'assistant');

            return response()->json($response);
        }

        if (! (bool) config('ai.enabled') || config('ai.provider') !== 'openai') {
            return $this->failureResponse(
                'configuration',
                __('intelligence.configuration_error'),
                503,
                false,
                kind: 'unavailable',
            );
        }

        if (! filled(config('ai.openai.api_key'))) {
            return $this->failureResponse(
                'configuration',
                __('intelligence.configuration_error'),
                503,
                false,
                kind: 'unavailable',
            );
        }

        if (! in_array('civic_assistant_chat', config('ai.gateway.enabled_operations', []), true)
            || config('ai.quota_ledger_provisioned', false) !== true
            || config('ai.quota_rollback_risk_accepted', false) !== true) {
            return $this->failureResponse(
                'gateway_unavailable',
                __('intelligence.unavailable'),
                503,
                false,
                kind: 'unavailable',
            );
        }

        $principal = $request->user()?->id ?? hash('sha256', $request->ip().'|'.$request->session()->getId());
        $dailyKey = 'intelligence-daily:'.$principal.':'.now()->toDateString();
        $dailyMaximum = max(1, (int) config('ai.limits.daily_requests', 100));

        if (RateLimiter::tooManyAttempts($dailyKey, $dailyMaximum)) {
            return $this->failureResponse(
                'daily_limit',
                __('intelligence.daily_limit'),
                429,
                false,
                kind: 'limit',
            );
        }

        $requestFingerprint = hash('sha256', $request->validated('request_id'));
        if (! Cache::add('intelligence-request:'.$requestFingerprint, true, now()->addMinutes(15))) {
            return $this->failureResponse(
                'duplicate_submission',
                __('intelligence.duplicate_submission'),
                409,
                false,
                kind: 'duplicate',
            );
        }

        $startedAt = hrtime(true);
        try {
            $answer = $assistant->respond([
                ...$conversation['messages'],
                ['role' => 'user', 'content' => $message],
            ], $request->user());
        } catch (AssistantProviderException $exception) {
            $durationMilliseconds = $exception->durationMilliseconds
                ?? (int) round((hrtime(true) - $startedAt) / 1_000_000);
            $exceptionClass = $exception->getPrevious() ? $exception->getPrevious()::class : $exception::class;

            Log::log(
                in_array($exception->category, ['configuration', 'invalid_request', 'unexpected_response'], true) ? 'error' : 'warning',
                'Kosova360 Intelligence provider request failed.',
                [
                    'provider' => 'openai',
                    'failure_category' => $exception->category,
                    'exception_class' => $exceptionClass,
                    'exception_message' => $exception->diagnosticMessage,
                    'http_status' => $exception->httpStatus,
                    'provider_request_id' => $exception->providerRequestId,
                    'provider_diagnostics' => $exception->diagnosticMetadata,
                    'request_duration_ms' => $durationMilliseconds,
                    'attempt_count' => $exception->attemptCount,
                    'retry_attempt_count' => max(0, $exception->attemptCount - 1),
                ],
            );

            return $this->providerFailureResponse($exception);
        } catch (\Throwable $exception) {
            Log::error('Kosova360 Intelligence failed unexpectedly.', [
                'provider' => 'openai',
                'failure_category' => 'internal_error',
                'exception_class' => $exception::class,
                'exception_message' => 'Unexpected application error while preparing an assistant response.',
                'http_status' => null,
                'request_duration_ms' => (int) round((hrtime(true) - $startedAt) / 1_000_000),
                'attempt_count' => 1,
                'retry_attempt_count' => 0,
            ]);

            return $this->failureResponse('internal_error', __('intelligence.error'), 500, false);
        }

        RateLimiter::hit($dailyKey, 86400);
        $this->append($request, $conversation, $message, 'user');
        $this->append($request, $conversation, $answer['message'], 'assistant');
        $draftOptions = $answer['draft'] === null ? [] : [
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn (CommunityCategory $category): array => [
                    'id' => $category->id,
                    'slug' => $category->slug,
                    'name' => $category->nameFor(app()->getLocale()),
                    'subcategories' => collect(CommunityReportCategories::subcategories($category->slug))
                        ->map(fn (string $key): array => ['key' => $key, 'name' => __('community_report.subcategories.'.$key)])
                        ->values()->all(),
                    'detail_fields' => CommunityReportCategories::detailFields($category->slug),
                ])->values()->all(),
            'municipalities' => Municipality::query()->active()->orderBy('name_en')->get()
                ->map(fn (Municipality $municipality): array => ['id' => $municipality->id, 'name' => $municipality->nameFor(app()->getLocale())])
                ->values()->all(),
        ];

        return response()->json([
            'success' => true,
            'message' => $answer['message'],
            'kind' => $answer['intent'],
            'draft' => $answer['draft'],
            'links' => $answer['links'],
            'options' => $draftOptions,
        ]);
    }

    private function providerFailureResponse(AssistantProviderException $exception): JsonResponse
    {
        [$message, $status] = match ($exception->category) {
            'connection_timeout' => [__('intelligence.connection_timeout'), 503],
            'request_timeout' => [__('intelligence.request_timeout'), 504],
            'connection_failure' => [__('intelligence.connection_failure'), 503],
            'rate_limited' => [$exception->retryAfterSeconds === null
                ? __('intelligence.rate_limited')
                : __('intelligence.rate_limited_wait', ['seconds' => $exception->retryAfterSeconds]), 429],
            'provider_unavailable' => [__('intelligence.provider_unavailable'), 503],
            'legacy_outbound_disabled' => [__('intelligence.unavailable'), 503],
            'configuration' => [__('intelligence.configuration_error'), 503],
            'authentication' => [__('intelligence.configuration_error'), 503],
            'insufficient_credits' => [__('intelligence.credits_exhausted'), 503],
            'temporary_failure', 'budget_exhausted' => [__('intelligence.provider_unavailable'), 503],
            'invalid_response', 'blocked' => [__('intelligence.unexpected_response'), 502],
            'invalid_request' => [__('intelligence.invalid_request'), 502],
            'unexpected_response', 'missing_message', 'malformed_response', 'invalid_response_structure',
            'missing_candidate', 'missing_content', 'missing_text', 'incomplete_response',
            'prompt_blocked', 'malformed_json', 'invalid_json_shape' => [__('intelligence.unexpected_response'), 502],
            default => [__('intelligence.error'), 503],
        };

        return $this->failureResponse(
            $exception->category,
            $message,
            $status,
            $exception->retryable,
            $exception->retryAfterSeconds,
            providerStatus: $exception->httpStatus,
            kind: in_array($exception->category, ['configuration', 'authentication', 'insufficient_credits', 'legacy_outbound_disabled'], true) ? 'unavailable' : null,
        );
    }

    private function failureResponse(
        string $code,
        string $message,
        int $status,
        bool $retryable,
        ?int $retryAfterSeconds = null,
        ?int $providerStatus = null,
        ?string $kind = null,
    ): JsonResponse {
        $error = [
            'code' => $code,
            'message' => $message,
            'retryable' => $retryable,
            'retry_after' => $retryAfterSeconds,
            'provider_status' => $providerStatus,
        ];
        $headers = $retryAfterSeconds === null ? [] : ['Retry-After' => (string) $retryAfterSeconds];

        return response()->json([
            'success' => false,
            'message' => $message,
            'kind' => $kind ?? 'error',
            'error' => $error,
        ], $status, $headers);
    }

    public function reset(Request $request): JsonResponse
    {
        $this->conversation($request);
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['message' => __('intelligence.cleared')]);
    }

    public function handoff(AssistantDraftHandoffRequest $request): RedirectResponse
    {
        $draft = $request->validated();

        return redirect()->route('community.reports.create')->withInput($draft);
    }

    /** @return array{owner: int|null, started_at: int, messages: list<array{role: string, content: string, time: string}>} */
    private function conversation(Request $request): array
    {
        $owner = $request->user()?->id;
        $conversation = $request->session()->get(self::SESSION_KEY);
        $expired = is_array($conversation)
            && now()->timestamp - (int) ($conversation['started_at'] ?? 0) > max(1, (int) config('ai.retention_minutes', 120)) * 60;

        if (! is_array($conversation) || ($conversation['owner'] ?? null) !== $owner || $expired) {
            $conversation = ['owner' => $owner, 'started_at' => now()->timestamp, 'messages' => []];
        }

        $request->session()->put(self::SESSION_KEY, $conversation);

        return $conversation;
    }

    /** @param array<string, mixed> $conversation */
    private function append(Request $request, array &$conversation, string $content, string $role): void
    {
        $conversation['messages'][] = [
            'role' => $role,
            'content' => $content,
            'time' => now()->toIso8601String(),
        ];
        $conversation['messages'] = array_slice($conversation['messages'], -20);
        $request->session()->put(self::SESSION_KEY, $conversation);
    }
}
