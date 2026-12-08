<?php

namespace Tests\Unit\Services\AI\Gateway;

use App\Services\AI\Gateway\AiStructuredOutput;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AiStructuredOutputTest extends TestCase
{
    public function test_structured_output_exposes_a_json_schema_object(): void
    {
        $output = new AiStructuredOutput(
            properties: ['summary' => ['type' => 'string']],
            required: ['summary'],
        );

        self::assertSame([
            'type' => 'object',
            'properties' => ['summary' => ['type' => 'string']],
            'required' => ['summary'],
            'additionalProperties' => false,
        ], $output->schema());
    }

    public function test_structured_output_rejects_undeclared_required_properties(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiStructuredOutput(['summary' => ['type' => 'string']], ['missing']);
    }

    public function test_structured_output_rejects_unsupported_schema_types(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiStructuredOutput(['summary' => ['type' => 'function']]);
    }

    public function test_structured_output_supports_openai_nullable_type_unions(): void
    {
        $output = new AiStructuredOutput([
            'summary' => ['type' => ['string', 'null']],
            'count' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
            'items' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 1, 'maxItems' => 5],
        ]);

        self::assertSame(['string', 'null'], $output->schema()['properties']['summary']['type']);
    }

    public function test_structured_output_rejects_inverted_numeric_bounds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiStructuredOutput(['count' => ['type' => 'integer', 'minimum' => 9, 'maximum' => 2]]);
    }

    public function test_structured_output_rejects_inverted_array_bounds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiStructuredOutput(['items' => ['type' => 'array', 'items' => ['type' => 'string'], 'minItems' => 4, 'maxItems' => 2]]);
    }

    public function test_structured_output_rejects_unimplemented_constraints(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiStructuredOutput(['summary' => ['type' => 'string', 'minLength' => 2]]);
    }
}
