<?php

namespace App\Services\AI\Gateway;

final readonly class AiRequest
{
    public const DEFAULT_MAX_INPUT_CHARACTERS = 50000;

    public const DEFAULT_MAX_OUTPUT_TOKENS = 900;

    public const DEFAULT_MAX_OUTPUT_CHARACTERS = 20000;

    public AiFeature $feature;

    public int $maxInputCharacters;

    public int $maxOutputTokens;

    public int $maxOutputCharacters;

    public AiGenerationSettings $generationSettings;

    public ?AiStructuredOutput $structuredOutput;

    public function __construct(public AiAuthorizedPayload $payload)
    {
        $this->feature = $payload->authorization()->feature();
        $this->maxInputCharacters = $payload->maxInputCharacters();
        $this->maxOutputTokens = $payload->maxOutputTokens();
        $this->maxOutputCharacters = $payload->maxOutputCharacters();
        $this->generationSettings = $payload->generationSettings();
        $this->structuredOutput = $payload->structuredOutput();
    }

    public function systemInstruction(): string
    {
        return $this->payload->systemInstruction();
    }

    /** @return list<AiMessage> */
    public function messages(): array
    {
        return $this->payload->messages();
    }

    /** @return array<string, scalar|null> */
    public function metadata(): array
    {
        return $this->payload->metadata();
    }

    public function inputCharacterCount(): int
    {
        return $this->payload->inputCharacterCount();
    }

    public function provider(): string
    {
        return $this->payload->provider();
    }

    public function model(): string
    {
        return $this->payload->model();
    }
}
