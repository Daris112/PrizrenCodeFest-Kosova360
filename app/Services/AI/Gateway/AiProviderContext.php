<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;
use LogicException;

/**
 * Provider timeout is cooperative: an adapter must honor it. The gateway cannot
 * forcibly cancel an adapter that ignores this context.
 */
final readonly class AiProviderContext
{
    public function __construct(
        public string $correlationId,
        public int $attemptNumber,
        public int $timeoutSeconds,
        public int $maxOutputTokens,
        public ?AiExecutionCapability $capability = null,
    ) {
        if ($attemptNumber < 1 || $timeoutSeconds < 1 || $maxOutputTokens < 1) {
            throw new InvalidArgumentException('AI provider attempt, timeout, and output values must be positive.');
        }

        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $correlationId) !== 1) {
            throw new InvalidArgumentException('AI provider correlation IDs must be UUIDs.');
        }
    }

    public function __serialize(): array
    {
        throw new LogicException('AI provider contexts cannot be serialized.');
    }

    public function __clone(): void
    {
        throw new LogicException('AI provider contexts cannot be cloned.');
    }
}
