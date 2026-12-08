<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;

final readonly class AiGenerationSettings
{
    /** @param list<string> $stopSequences */
    public function __construct(
        public ?float $temperature = null,
        public ?float $topP = null,
        public ?int $topK = null,
        public array $stopSequences = [],
    ) {
        if ($temperature !== null && ($temperature < 0 || $temperature > 2)) {
            throw new InvalidArgumentException('AI temperature must be between 0 and 2.');
        }

        if ($topP !== null && ($topP <= 0 || $topP > 1)) {
            throw new InvalidArgumentException('AI topP must be greater than 0 and at most 1.');
        }

        if ($topK !== null && $topK < 1) {
            throw new InvalidArgumentException('AI topK must be positive.');
        }

        if (! array_is_list($stopSequences) || count($stopSequences) > 5) {
            throw new InvalidArgumentException('AI stop sequences must be a list containing at most five values.');
        }

        foreach ($stopSequences as $stopSequence) {
            if (! is_string($stopSequence) || trim($stopSequence) === '') {
                throw new InvalidArgumentException('AI stop sequences must contain non-empty strings.');
            }
        }
    }
}
