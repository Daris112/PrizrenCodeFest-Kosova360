<?php

namespace App\Services\AI\Gateway;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use stdClass;
use Throwable;
use WeakMap;

class AiGateway
{
    private const EXECUTION_CAPABILITY_LIFETIME_SECONDS = 10;

    private static ?string $executionCapabilitySigningKey = null;

    /** @var WeakMap<AiExecutionCapability, true>|null */
    private static ?WeakMap $issuedExecutionCapabilities = null;

    public function __construct(
        private AiProviderFactory $providers,
        private AiPrivacyPolicyContract $privacyPolicy,
        private AiQuotaLimiter $quotaLimiter,
    ) {}

    public function generate(AiRequest $request): AiResponse
    {
        if (! (bool) config('ai.enabled', false)) {
            throw new AiProviderException(AiFailureCategory::Configuration);
        }

        $feature = $request->feature->value;
        $inputLimit = min(
            $request->maxInputCharacters,
            max(1, (int) config('ai.gateway.max_input_characters', 50000)),
            max(1, (int) config("ai.features.{$feature}.max_input_characters", 50000)),
        );
        $outputTokenLimit = min(
            $request->maxOutputTokens,
            max(1, (int) config('ai.gateway.max_output_tokens', 900)),
            max(1, (int) config("ai.features.{$feature}.max_output_tokens", 900)),
        );
        $outputCharacterLimit = min(
            $request->maxOutputCharacters,
            max(1, (int) config('ai.gateway.max_output_characters', 20000)),
            max(1, (int) config("ai.features.{$feature}.max_output_characters", 20000)),
        );

        if ($request->inputCharacterCount() > $inputLimit) {
            throw new AiProviderException(AiFailureCategory::InvalidRequest);
        }

        $correlationId = (string) Str::uuid();
        $providerName = $request->provider();
        $provider = null;
        $totalBudgetMilliseconds = max(1000, min(120000, (int) config('ai.gateway.total_timeout', 55000) * 1000));
        $attemptTimeoutSeconds = max(1, min(120, (int) config('ai.gateway.attempt_timeout', 60)));
        $maxRetries = max(0, min(2, (int) config("ai.features.{$feature}.max_retries", config('ai.gateway.max_retries', 1))));
        $retryBaseDelayMilliseconds = max(0, min(10000, (int) config('ai.gateway.retry_base_delay_ms', 500)));
        $retryMaxDelayMilliseconds = max(0, min(10000, (int) config('ai.gateway.retry_max_delay_ms', 3000)));
        $requestStartedAt = hrtime(true);

        for ($attempt = 1; ; $attempt++) {
            $remainingMilliseconds = $this->remainingMilliseconds($requestStartedAt, $totalBudgetMilliseconds);
            if ($remainingMilliseconds < 1000) {
                $exception = new AiProviderException(AiFailureCategory::BudgetExhausted, retryable: false);
                $this->logOutcome($request, $providerName, $correlationId, null, $attempt - 1, $requestStartedAt, $exception);

                throw $exception;
            }

            $this->privacyPolicy->authorize($request);
            $provider ??= $this->providers->make($request);
            if ($providerName === 'openai' && trim((string) config('ai.openai.api_key', '')) === '') {
                throw new AiProviderException(AiFailureCategory::Configuration);
            }

            $context = new AiProviderContext(
                correlationId: $correlationId,
                attemptNumber: $attempt,
                timeoutSeconds: min($attemptTimeoutSeconds, max(1, (int) floor($remainingMilliseconds / 1000))),
                maxOutputTokens: $outputTokenLimit,
                capability: $this->reserveAndIssueCapability($request, $attempt, $correlationId),
            );

            try {
                $response = $provider->generate($request, $context);
                if ($this->remainingMilliseconds($requestStartedAt, $totalBudgetMilliseconds) < 1) {
                    throw new AiProviderException(AiFailureCategory::BudgetExhausted);
                }
                $response = $this->validateResponse($request, $response, $correlationId, $outputCharacterLimit);
                $this->logOutcome($request, $providerName, $correlationId, $response, $attempt, $requestStartedAt);

                return $response;
            } catch (AiProviderException $exception) {
                $this->logOutcome($request, $providerName, $correlationId, null, $attempt, $requestStartedAt, $exception);
                $retryDelayMilliseconds = $this->retryDelay($exception, $attempt, $maxRetries, $retryBaseDelayMilliseconds, $retryMaxDelayMilliseconds);
                if ($retryDelayMilliseconds === null) {
                    throw $exception;
                }

                if ($this->remainingMilliseconds($requestStartedAt, $totalBudgetMilliseconds) < $retryDelayMilliseconds + 1000) {
                    $budgetException = new AiProviderException(
                        AiFailureCategory::BudgetExhausted,
                        retryable: false,
                        httpStatus: $exception->httpStatus,
                        providerRequestId: $exception->providerRequestId,
                    );
                    $this->logOutcome($request, $providerName, $correlationId, null, $attempt, $requestStartedAt, $budgetException);

                    throw $budgetException;
                }

                if ($retryDelayMilliseconds > 0) {
                    usleep($retryDelayMilliseconds * 1000);
                }
            } catch (Throwable) {
                $exception = new AiProviderException(AiFailureCategory::TemporaryFailure);
                $this->logOutcome($request, $providerName, $correlationId, null, $attempt, $requestStartedAt, $exception);

                throw $exception;
            }
        }
    }

    /**
     * Consume one exact capability before the adapter proceeds. Only capabilities
     * issued by this process-local gateway instance are accepted.
     */
    public static function consumeExecutionCapability(
        AiExecutionCapability $capability,
        AiRequest $request,
        AiProviderContext $context,
    ): void {
        $issuedCapabilities = self::$issuedExecutionCapabilities;
        if ($issuedCapabilities === null || ! isset($issuedCapabilities[$capability])) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        $expectedClaims = [
            'request_digest' => $request->payload->digest(),
            'provider' => $request->provider(),
            'model' => $request->model(),
            'operation' => $request->payload->authorization()->operation(),
            'attempt_number' => $context->attemptNumber,
            'correlation_id' => $context->correlationId,
            'issued_at' => $capability->claims()['issued_at'] ?? 0,
            'expires_at' => $capability->claims()['expires_at'] ?? 0,
            'nonce' => $capability->claims()['nonce'] ?? '',
            'reservation_id' => $capability->reservationId() ?? '',
        ];
        $claims = $capability->claims();
        $now = now()->timestamp;
        $signingKey = self::$executionCapabilitySigningKey;

        if ($signingKey === null || $claims !== $expectedClaims
            || ! is_int($claims['issued_at']) || ! is_int($claims['expires_at'])
            || $claims['issued_at'] > $now || $claims['expires_at'] <= $now
            || $claims['expires_at'] - $claims['issued_at'] > self::EXECUTION_CAPABILITY_LIFETIME_SECONDS
            || ! is_string($claims['nonce']) || $claims['nonce'] === '') {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        try {
            $expectedSignature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), $signingKey);
        } catch (JsonException) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        if (! $capability->verifies($expectedSignature)) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        unset($issuedCapabilities[$capability]);
    }

    private function reserveAndIssueCapability(AiRequest $request, int $attempt, string $correlationId): AiExecutionCapability
    {
        $reservationId = $this->quotaLimiter->consume($request->payload->authorization(), $correlationId);

        $issuedAt = now()->timestamp;
        $claims = [
            'request_digest' => $request->payload->digest(),
            'provider' => $request->provider(),
            'model' => $request->model(),
            'operation' => $request->payload->authorization()->operation(),
            'attempt_number' => $attempt,
            'correlation_id' => $correlationId,
            'issued_at' => $issuedAt,
            'expires_at' => $issuedAt + self::EXECUTION_CAPABILITY_LIFETIME_SECONDS,
            'nonce' => (string) Str::uuid(),
            'reservation_id' => $reservationId,
        ];

        try {
            self::$executionCapabilitySigningKey ??= random_bytes(32);
            $signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), self::$executionCapabilitySigningKey);
        } catch (Throwable) {
            throw new AiProviderException(AiFailureCategory::Configuration);
        }

        $capability = new AiExecutionCapability($claims, $signature);
        self::$issuedExecutionCapabilities ??= new WeakMap;
        self::$issuedExecutionCapabilities[$capability] = true;

        return $capability;
    }

    private function validateResponse(AiRequest $request, AiResponse $response, string $correlationId, int $outputCharacterLimit): AiResponse
    {
        if ($response->correlationId !== $correlationId || $response->provider === '' || $response->model === '') {
            throw new AiProviderException(AiFailureCategory::InvalidResponse);
        }

        if ($response->finishStatus === AiFinishStatus::Blocked) {
            throw new AiProviderException(AiFailureCategory::Blocked);
        }

        if ($response->finishStatus !== AiFinishStatus::Complete || ! is_string($response->text) || trim($response->text) === '') {
            throw new AiProviderException(AiFailureCategory::InvalidResponse);
        }

        if (mb_strlen($response->text) > $outputCharacterLimit) {
            throw new AiProviderException(AiFailureCategory::InvalidResponse);
        }

        if ($request->structuredOutput === null) {
            return $response;
        }

        try {
            $structuredValue = json_decode($response->text, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AiProviderException(AiFailureCategory::InvalidResponse);
        }

        $schema = $request->structuredOutput->schema();
        if (! $structuredValue instanceof stdClass || ! $this->matchesSchema($structuredValue, $schema)) {
            throw new AiProviderException(AiFailureCategory::InvalidResponse);
        }

        return $response->withStructuredContent($this->normalizeObject($structuredValue));
    }

    /** @param array<string, mixed> $schema */
    private function matchesSchema(mixed $value, array $schema): bool
    {
        $types = is_array($schema['type']) ? $schema['type'] : [$schema['type']];
        $typeMatches = false;
        foreach ($types as $type) {
            $typeMatches = $typeMatches || match ($type) {
                'object' => $value instanceof stdClass,
                'array' => is_array($value) && array_is_list($value),
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'null' => $value === null,
                default => false,
            };
        }
        if (! $typeMatches) {
            return false;
        }

        if (is_float($value) && ! is_finite($value)) {
            return false;
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return false;
        }

        if (is_int($value) || is_float($value)) {
            if (isset($schema['minimum']) && $value < $schema['minimum']) {
                return false;
            }
            if (isset($schema['maximum']) && $value > $schema['maximum']) {
                return false;
            }
        }

        if ($value instanceof stdClass) {
            $properties = $schema['properties'];
            $values = get_object_vars($value);
            foreach ($schema['required'] ?? [] as $required) {
                if (! array_key_exists($required, $values)) {
                    return false;
                }
            }
            if (($schema['additionalProperties'] ?? false) === false && array_diff(array_keys($values), array_keys($properties)) !== []) {
                return false;
            }
            foreach ($values as $name => $propertyValue) {
                if (isset($properties[$name]) && ! $this->matchesSchema($propertyValue, $properties[$name])) {
                    return false;
                }
            }
        }

        if (is_array($value)) {
            if (isset($schema['minItems']) && count($value) < $schema['minItems']) {
                return false;
            }
            if (isset($schema['maxItems']) && count($value) > $schema['maxItems']) {
                return false;
            }
            foreach ($value as $item) {
                if (! $this->matchesSchema($item, $schema['items'])) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @return array<string, mixed> */
    private function normalizeObject(stdClass $value): array
    {
        $normalized = [];
        foreach (get_object_vars($value) as $key => $item) {
            $normalized[$key] = $item instanceof stdClass
                ? $this->normalizeObject($item)
                : $this->normalizeValue($item);
        }

        return $normalized;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            return $this->normalizeObject($value);
        }

        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->normalizeValue($item), $value);
        }

        return $value;
    }

    private function retryDelay(
        AiProviderException $exception,
        int $attempt,
        int $maxRetries,
        int $baseDelayMilliseconds,
        int $maximumDelayMilliseconds,
    ): ?int {
        // Retries are at-least-once and may trigger a second billable generation.
        if (! $exception->retryable || $attempt > $maxRetries) {
            return null;
        }

        if ($exception->retryAfterMilliseconds !== null) {
            return $exception->retryAfterMilliseconds <= $maximumDelayMilliseconds
                ? $exception->retryAfterMilliseconds
                : null;
        }

        if ($maximumDelayMilliseconds === 0) {
            return 0;
        }

        return min($baseDelayMilliseconds * (2 ** max(0, $attempt - 1)), $maximumDelayMilliseconds);
    }

    private function remainingMilliseconds(int $startedAt, int $totalBudgetMilliseconds): int
    {
        return max(0, $totalBudgetMilliseconds - (int) round((hrtime(true) - $startedAt) / 1_000_000));
    }

    private function logOutcome(
        AiRequest $request,
        string $provider,
        string $correlationId,
        ?AiResponse $response,
        int $attempt,
        int $startedAt,
        ?AiProviderException $exception = null,
    ): void {
        if (! (bool) config('ai.gateway.safe_telemetry', true)) {
            return;
        }

        $usage = [];
        foreach (['input_tokens', 'output_tokens', 'total_tokens'] as $usageKey) {
            if (isset($response?->usage[$usageKey]) && is_int($response->usage[$usageKey]) && $response->usage[$usageKey] >= 0) {
                $usage[$usageKey] = $response->usage[$usageKey];
            }
        }

        $context = [
            'feature' => $request->feature->value,
            'operation' => $this->operationName($request),
            'provider' => $provider,
            'model' => $response?->model,
            'correlation_id' => $correlationId,
            'attempt_count' => $attempt,
            'duration_ms' => (int) round((hrtime(true) - $startedAt) / 1_000_000),
            'input_characters' => $request->inputCharacterCount(),
            'failure_category' => $exception?->category->value,
            'http_status' => $exception?->httpStatus,
            'provider_request_id' => $exception?->providerRequestId,
            'usage' => $usage,
        ];

        $diagnostics = AiTransportDiagnostics::sanitize($exception?->diagnosticMetadata ?? []);
        if ($diagnostics !== []) {
            $context['provider_diagnostics'] = $diagnostics;
        }

        Log::log($exception === null ? 'info' : 'warning', 'AI gateway request completed.', $context);
    }

    private function operationName(AiRequest $request): string
    {
        return AiTransportDiagnostics::operationName($request->payload->authorization()->operation());
    }
}
