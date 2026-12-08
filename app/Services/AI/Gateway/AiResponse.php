<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;

final readonly class AiResponse
{
    /**
     * @param  array<string, mixed>|null  $structuredContent
     * @param  array{input_tokens?: int|null, output_tokens?: int|null, total_tokens?: int|null}  $usage
     */
    public function __construct(
        public ?string $text,
        public ?array $structuredContent,
        public string $provider,
        public string $model,
        public AiFinishStatus $finishStatus,
        public array $usage,
        public string $correlationId,
    ) {
        if (trim($provider) === '' || trim($model) === '') {
            throw new InvalidArgumentException('AI response provider and model identifiers are required.');
        }

        if ($text !== null && trim($text) === '') {
            throw new InvalidArgumentException('AI response text must not be empty.');
        }

        if ($text === null && $structuredContent === null && $finishStatus === AiFinishStatus::Complete) {
            throw new InvalidArgumentException('A complete AI response must contain text or structured content.');
        }

        if (array_diff(array_keys($usage), ['input_tokens', 'output_tokens', 'total_tokens']) !== []) {
            throw new InvalidArgumentException('AI usage metadata contains unsupported fields.');
        }
        foreach (['input_tokens', 'output_tokens', 'total_tokens'] as $key) {
            if (array_key_exists($key, $usage) && $usage[$key] !== null && (! is_int($usage[$key]) || $usage[$key] < 0)) {
                throw new InvalidArgumentException('AI usage metadata must contain non-negative integer token counts.');
            }
        }

        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $correlationId) !== 1) {
            throw new InvalidArgumentException('AI response correlation IDs must be UUIDs.');
        }
    }

    /** @param array<string, mixed> $content */
    public function withStructuredContent(array $content): self
    {
        return new self(
            text: null,
            structuredContent: $content,
            provider: $this->provider,
            model: $this->model,
            finishStatus: $this->finishStatus,
            usage: $this->usage,
            correlationId: $this->correlationId,
        );
    }
}
