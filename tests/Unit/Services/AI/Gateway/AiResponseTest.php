<?php

namespace Tests\Unit\Services\AI\Gateway;

use App\Services\AI\Gateway\AiFinishStatus;
use App\Services\AI\Gateway\AiResponse;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AiResponseTest extends TestCase
{
    public function test_response_exposes_normalized_usage_and_structured_content(): void
    {
        $response = new AiResponse(
            text: '{"summary":"Stable"}',
            structuredContent: null,
            provider: 'openai',
            model: 'test-model',
            finishStatus: AiFinishStatus::Complete,
            usage: ['input_tokens' => 12, 'output_tokens' => 4, 'total_tokens' => 16],
            correlationId: 'a36d451c-4bd5-4a5d-9e8f-cc850c249426',
        );
        $structuredResponse = $response->withStructuredContent(['summary' => 'Stable']);

        self::assertSame(['summary' => 'Stable'], $structuredResponse->structuredContent);
        self::assertSame(['input_tokens' => 12, 'output_tokens' => 4, 'total_tokens' => 16], $structuredResponse->usage);
        self::assertSame(AiFinishStatus::Complete, $structuredResponse->finishStatus);
    }

    public function test_response_rejects_invalid_correlation_ids(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiResponse('answer', null, 'openai', 'test-model', AiFinishStatus::Complete, [], 'not-a-uuid');
    }

    public function test_response_rejects_negative_usage_counts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiResponse(
            'answer', null, 'openai', 'test-model', AiFinishStatus::Complete,
            ['output_tokens' => -1], 'a36d451c-4bd5-4a5d-9e8f-cc850c249426',
        );
    }

    public function test_response_rejects_unrecognized_usage_fields(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiResponse(
            'answer', null, 'openai', 'test-model', AiFinishStatus::Complete,
            ['private_prompt' => 'sensitive'], 'a36d451c-4bd5-4a5d-9e8f-cc850c249426',
        );
    }

    public function test_response_rejects_empty_complete_text(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AiResponse('', null, 'openai', 'test-model', AiFinishStatus::Complete, [], 'a36d451c-4bd5-4a5d-9e8f-cc850c249426');
    }
}
