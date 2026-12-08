<?php

namespace App\Services\AI;

use RuntimeException;
use Throwable;

class AssistantProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $category,
        public readonly bool $retryable,
        public readonly ?int $httpStatus,
        public readonly ?int $retryAfterSeconds,
        public readonly ?int $durationMilliseconds,
        public readonly int $attemptCount,
        public readonly string $diagnosticMessage,
        ?Throwable $previous = null,
        public readonly ?string $providerRequestId = null,
        public readonly array $diagnosticMetadata = [],
    ) {
        parent::__construct($diagnosticMessage, previous: $previous);
    }
}
