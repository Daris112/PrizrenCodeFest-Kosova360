<?php

namespace App\Services\AI\Gateway;

use App\Contracts\GenerativeAiProvider;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use stdClass;

class OpenAiProvider implements GenerativeAiProvider
{
    private const BASE_URL = 'https://api.openai.com/v1';

    public function __construct(private AiPrivacyPolicyContract $privacyPolicy, private AiQuotaLimiter $quotaLimiter) {}

    public function generate(AiRequest $request, AiProviderContext $context): AiResponse
    {
        $capability = $context->capability;
        $reservationId = $capability?->reservationId();
        if ($capability === null || $reservationId === null) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        $transmissionAttempted = false;
        try {
            if (! (bool) config('ai.enabled', false)) {
                throw new AiProviderException(AiFailureCategory::Configuration);
            }
            if ($context->maxOutputTokens !== $request->maxOutputTokens) {
                throw new AiProviderException(AiFailureCategory::PolicyDenied);
            }
            if ($request->generationSettings->topK !== null || $request->generationSettings->stopSequences !== []) {
                throw new AiProviderException(AiFailureCategory::InvalidRequest);
            }

            $apiKey = config('ai.openai.api_key');
            $model = $request->model();
            if (! is_string($apiKey) || trim($apiKey) === '' || $model === '') {
                throw new AiProviderException(AiFailureCategory::Configuration);
            }

            $payload = [
                'model' => $model,
                'instructions' => $request->systemInstruction(),
                'input' => array_map(static fn (AiMessage $message): array => [
                    'role' => $message->role === AiMessageRole::Assistant ? 'assistant' : 'user',
                    'content' => $message->content,
                ], $request->messages()),
                'max_output_tokens' => $context->maxOutputTokens,
                'store' => false,
            ];

            if ($request->generationSettings->temperature !== null) {
                $payload['temperature'] = $request->generationSettings->temperature;
            }
            if ($request->generationSettings->topP !== null) {
                $payload['top_p'] = $request->generationSettings->topP;
            }
            if ($request->structuredOutput !== null) {
                $payload['text'] = [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => 'kosova360_ai_response',
                        'strict' => false,
                        'schema' => $request->structuredOutput->schema(),
                    ],
                ];
            }

            $connectTimeout = min(max(1, (int) config('ai.openai.connect_timeout', 5)), $context->timeoutSeconds);
            $operation = AiTransportDiagnostics::operationName($request->payload->authorization()->operation());
            $transferStats = null;
            $pendingRequest = Http::baseUrl(self::BASE_URL)
                ->acceptJson()
                ->withToken($apiKey)
                ->connectTimeout($connectTimeout)
                ->timeout($context->timeoutSeconds)
                ->withOptions([
                    'on_stats' => static function (TransferStats $stats) use (&$transferStats): void {
                        $transferStats = $stats;
                    },
                ]);

            AiGateway::consumeExecutionCapability($capability, $request, $context);
            $this->privacyPolicy->authorize($request);
            $this->quotaLimiter->commit($reservationId);
            $transmissionAttempted = true;

            try {
                $response = $pendingRequest->post('responses', $payload);
            } catch (ConnectionException $exception) {
                $diagnostics = AiTransportDiagnostics::fromTransferStats(
                    $transferStats,
                    $operation,
                    $context->correlationId,
                    $exception,
                );
                $this->logTransferDiagnostics($diagnostics);
                $timedOut = $diagnostics['transport_category'] === 'connection_timeout';

                throw new AiProviderException(
                    category: $timedOut ? AiFailureCategory::ConnectionTimeout : AiFailureCategory::TemporaryFailure,
                    retryable: true,
                    diagnosticMetadata: $diagnostics,
                );
            }

            $this->logTransferDiagnostics(AiTransportDiagnostics::fromTransferStats(
                $transferStats,
                $operation,
                $context->correlationId,
            ));

            if (! $response->successful()) {
                throw $this->exceptionForResponse($response);
            }

            return $this->normalizeResponse($response, $model, $context->correlationId);
        } finally {
            if (! $transmissionAttempted) {
                $this->quotaLimiter->release($reservationId);
            }
        }
    }

    /** @param array<string, bool|float|int|string> $diagnostics */
    private function logTransferDiagnostics(array $diagnostics): void
    {
        if ((bool) config('ai.gateway.safe_telemetry', true) && $diagnostics !== []) {
            Log::info('OpenAI Guzzle transfer diagnostics.', $diagnostics);
        }
    }

    private function exceptionForResponse(Response $response): AiProviderException
    {
        $status = $response->status();
        $providerErrorCode = $response->json('error.code');
        $category = in_array($providerErrorCode, ['insufficient_quota', 'billing_hard_limit_reached'], true)
            ? AiFailureCategory::InsufficientCredits
            : match ($status) {
                401, 403 => AiFailureCategory::Authentication,
                408 => AiFailureCategory::ConnectionTimeout,
                429 => AiFailureCategory::RateLimited,
                500, 502, 503, 504 => AiFailureCategory::TemporaryFailure,
                default => AiFailureCategory::InvalidRequest,
            };

        return new AiProviderException(
            category: $category,
            retryable: in_array($category, [AiFailureCategory::ConnectionTimeout, AiFailureCategory::RateLimited, AiFailureCategory::TemporaryFailure], true),
            httpStatus: $status,
            retryAfterMilliseconds: $this->retryAfterMilliseconds($response),
            providerRequestId: $this->providerRequestId($response),
            diagnosticMetadata: $this->safeProviderErrorCode($response),
        );
    }

    private function normalizeResponse(Response $response, string $model, string $correlationId): AiResponse
    {
        try {
            $body = json_decode($response->body(), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AiProviderException(AiFailureCategory::InvalidResponse, httpStatus: $response->status());
        }

        if (! $body instanceof stdClass || ! is_string($body->status ?? null)) {
            throw new AiProviderException(AiFailureCategory::InvalidResponse, httpStatus: $response->status());
        }

        $usage = $this->usage($body->usage ?? null);
        $providerRequestId = $this->providerRequestId($response);
        if ($body->status === 'incomplete') {
            $finishStatus = ($body->incomplete_details->reason ?? null) === 'content_filter'
                ? AiFinishStatus::Blocked
                : AiFinishStatus::Length;

            return new AiResponse(null, null, 'openai', $model, $finishStatus, $usage, $correlationId);
        }
        if ($body->status !== 'completed' || ! is_array($body->output ?? null)) {
            throw new AiProviderException(
                AiFailureCategory::InvalidResponse,
                httpStatus: $response->status(),
                providerRequestId: $providerRequestId,
            );
        }

        $text = [];
        foreach ($body->output as $item) {
            if (! $item instanceof stdClass || ($item->type ?? null) !== 'message' || ! is_array($item->content ?? null)) {
                continue;
            }
            foreach ($item->content as $part) {
                if (! $part instanceof stdClass) {
                    continue;
                }
                if (($part->type ?? null) === 'refusal') {
                    return new AiResponse(null, null, 'openai', $model, AiFinishStatus::Blocked, $usage, $correlationId);
                }
                if (($part->type ?? null) === 'output_text' && is_string($part->text ?? null)) {
                    $text[] = $part->text;
                }
            }
        }

        $output = trim(implode('', $text));
        if ($output === '') {
            throw new AiProviderException(
                AiFailureCategory::InvalidResponse,
                httpStatus: $response->status(),
                providerRequestId: $providerRequestId,
            );
        }

        return new AiResponse($output, null, 'openai', $model, AiFinishStatus::Complete, $usage, $correlationId);
    }

    /** @return array{input_tokens?: int, output_tokens?: int, total_tokens?: int} */
    private function usage(mixed $usage): array
    {
        if (! $usage instanceof stdClass) {
            return [];
        }

        $normalized = [];
        foreach (['input_tokens', 'output_tokens', 'total_tokens'] as $key) {
            $value = $usage->{$key} ?? null;
            if (is_int($value) && $value >= 0) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    private function retryAfterMilliseconds(Response $response): ?int
    {
        $retryAfter = $response->header('Retry-After');
        if (! is_string($retryAfter) || trim($retryAfter) === '' || ! is_numeric($retryAfter)) {
            return null;
        }

        return min(300000, max(0, (int) ceil((float) $retryAfter * 1000)));
    }

    private function providerRequestId(Response $response): ?string
    {
        $requestId = $response->header('x-request-id');

        return is_string($requestId) && preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $requestId) === 1
            ? $requestId
            : null;
    }

    /** @return array<string, string> */
    private function safeProviderErrorCode(Response $response): array
    {
        $code = $response->json('error.code');

        return is_string($code) && preg_match('/\A[a-zA-Z0-9._-]{1,64}\z/', $code) === 1
            ? ['provider_error_code' => $code]
            : [];
    }
}
