<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;
use JsonException;

final class AiRequestIntegrity
{
    /**
     * @param  list<AiMessage>  $messages
     * @param  array<string, scalar|null>  $metadata
     */
    public static function digest(
        AiFeature $feature,
        string $operation,
        string $provider,
        string $model,
        string $systemInstruction,
        array $messages,
        array $metadata,
        ?AiStructuredOutput $structuredOutput,
        AiGenerationSettings $generationSettings,
        int $maxInputCharacters,
        int $maxOutputTokens,
        int $maxOutputCharacters,
    ): string {
        foreach ($messages as $message) {
            if (! $message instanceof AiMessage) {
                throw new InvalidArgumentException('AI request messages are invalid.');
            }
        }

        $request = [
            'feature' => $feature->value,
            'operation' => $operation,
            'provider' => $provider,
            'model' => $model,
            'system_instruction' => $systemInstruction,
            'messages' => array_map(static fn (AiMessage $message): array => [
                'role' => $message->role->value,
                'parts' => [['type' => 'text', 'text' => $message->content]],
            ], $messages),
            'metadata' => $metadata,
            'structured_output' => $structuredOutput?->schema(),
            'generation_settings' => [
                'temperature' => $generationSettings->temperature,
                'top_p' => $generationSettings->topP,
                'top_k' => $generationSettings->topK,
                'stop_sequences' => $generationSettings->stopSequences,
            ],
            'budgets' => [
                'max_input_characters' => $maxInputCharacters,
                'max_output_tokens' => $maxOutputTokens,
                'max_output_characters' => $maxOutputCharacters,
            ],
        ];

        try {
            return hash('sha256', self::canonicalJson($request));
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('AI request integrity data is invalid.', previous: $exception);
        }
    }

    /** @throws JsonException */
    public static function canonicalJson(mixed $value): string
    {
        return json_encode(
            self::canonicalize($value),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
        );
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }

        ksort($value, SORT_STRING);

        foreach ($value as $key => $item) {
            $value[$key] = self::canonicalize($item);
        }

        return $value;
    }
}
