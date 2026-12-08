<?php

namespace App\Services\AI\Gateway;

use RuntimeException;

final class AiProviderException extends RuntimeException
{
    /**
     * @param  array<string, scalar|null>  $diagnosticMetadata
     */
    public function __construct(
        public readonly AiFailureCategory $category,
        public readonly bool $retryable = false,
        public readonly ?int $httpStatus = null,
        public readonly ?int $retryAfterMilliseconds = null,
        public readonly ?string $providerRequestId = null,
        public readonly array $diagnosticMetadata = [],
    ) {
        parent::__construct($category->value);
    }
}
