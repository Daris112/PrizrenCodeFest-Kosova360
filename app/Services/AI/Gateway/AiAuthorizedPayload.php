<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;
use LogicException;

final readonly class AiAuthorizedPayload
{
    /**
     * @param  list<AiMessage>  $messages
     * @param  array<string, scalar|null>  $metadata
     */
    private function __construct(
        private AiAuthorizationContext $authorization,
        private string $systemInstruction,
        private array $messages,
        private array $metadata,
        private ?AiStructuredOutput $structuredOutput,
        private AiGenerationSettings $generationSettings,
        private int $maxInputCharacters,
        private int $maxOutputTokens,
        private int $maxOutputCharacters,
        private string $provider,
        private string $model,
    ) {}

    /**
     * @param  list<AiMessage>  $messages
     * @param  array<string, scalar|null>  $metadata
     */
    public static function fromTrustedAuthorization(
        AiAuthorizationContext $authorization,
        string $systemInstruction,
        array $messages,
        array $metadata,
        ?AiStructuredOutput $structuredOutput,
        AiGenerationSettings $generationSettings,
        int $maxInputCharacters,
        int $maxOutputTokens,
        int $maxOutputCharacters,
        string $provider,
        string $model,
    ): self {
        if (! $authorization->isAuthentic() || trim($systemInstruction) === '' || ! array_is_list($messages) || $messages === []
            || $maxInputCharacters < 1 || $maxOutputTokens < 1 || $maxOutputCharacters < 1
            || $provider === '' || $model === '') {
            throw new InvalidArgumentException('AI payload requires a valid trusted authorization.');
        }

        foreach ($messages as $message) {
            if (! $message instanceof AiMessage) {
                throw new InvalidArgumentException('AI payload messages are invalid.');
            }
        }

        foreach ($metadata as $key => $value) {
            if (! is_string($key) || ! is_scalar($value) && $value !== null) {
                throw new InvalidArgumentException('AI payload metadata is invalid.');
            }
        }

        $payload = new self(
            $authorization,
            $systemInstruction,
            $messages,
            $metadata,
            $structuredOutput,
            $generationSettings,
            $maxInputCharacters,
            $maxOutputTokens,
            $maxOutputCharacters,
            $provider,
            $model,
        );
        if (! $authorization->matchesPayload($payload)) {
            throw new InvalidArgumentException('AI payload does not match its authorization context.');
        }

        return $payload;
    }

    public function authorization(): AiAuthorizationContext
    {
        return $this->authorization;
    }

    public function systemInstruction(): string
    {
        return $this->systemInstruction;
    }

    /** @return list<AiMessage> */
    public function messages(): array
    {
        return $this->messages;
    }

    /** @return array<string, scalar|null> */
    public function metadata(): array
    {
        return $this->metadata;
    }

    public function structuredOutput(): ?AiStructuredOutput
    {
        return $this->structuredOutput;
    }

    public function generationSettings(): AiGenerationSettings
    {
        return $this->generationSettings;
    }

    public function maxInputCharacters(): int
    {
        return $this->maxInputCharacters;
    }

    public function maxOutputTokens(): int
    {
        return $this->maxOutputTokens;
    }

    public function maxOutputCharacters(): int
    {
        return $this->maxOutputCharacters;
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function model(): string
    {
        return $this->model;
    }

    public function digest(): string
    {
        return AiRequestIntegrity::digest(
            $this->authorization->feature(),
            $this->authorization->operation(),
            $this->provider,
            $this->model,
            $this->systemInstruction,
            $this->messages,
            $this->metadata,
            $this->structuredOutput,
            $this->generationSettings,
            $this->maxInputCharacters,
            $this->maxOutputTokens,
            $this->maxOutputCharacters,
        );
    }

    public function inputCharacterCount(): int
    {
        return mb_strlen($this->systemInstruction)
            + array_sum(array_map(static fn (AiMessage $message): int => mb_strlen($message->content), $this->messages));
    }

    public function __serialize(): array
    {
        throw new LogicException('AI authorized payloads cannot be serialized.');
    }

    public function __clone(): void
    {
        throw new LogicException('AI authorized payloads cannot be cloned.');
    }

    /** @return array{feature: string, operation: string, message_count: int, input_characters: int} */
    public function __debugInfo(): array
    {
        return [
            'feature' => $this->authorization->feature()->value,
            'operation' => $this->authorization->operation(),
            'message_count' => count($this->messages),
            'input_characters' => $this->inputCharacterCount(),
        ];
    }
}
