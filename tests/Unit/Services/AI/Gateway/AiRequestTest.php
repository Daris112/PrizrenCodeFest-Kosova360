<?php

namespace Tests\Unit\Services\AI\Gateway;

use App\Services\AI\Gateway\AiAuthorizationContext;
use App\Services\AI\Gateway\AiRequest;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class AiRequestTest extends TestCase
{
    public function test_authorization_context_has_a_private_constructor(): void
    {
        $constructor = new ReflectionMethod(AiAuthorizationContext::class, '__construct');

        self::assertTrue($constructor->isPrivate());
    }

    public function test_request_requires_a_trusted_authorized_payload(): void
    {
        $constructor = new ReflectionMethod(AiRequest::class, '__construct');
        $parameters = array_map(static fn ($parameter): string => $parameter->getName(), $constructor->getParameters());

        self::assertSame('payload', $parameters[0]);
        self::assertNotContains('feature', $parameters);
        self::assertNotContains('dataClassification', $parameters);
        self::assertNotContains('consentGrantedAt', $parameters);
        self::assertNotContains('systemInstruction', $parameters);
        self::assertNotContains('messages', $parameters);
        self::assertNotContains('structuredOutput', $parameters);
        self::assertNotContains('generationSettings', $parameters);
        self::assertNotContains('maxOutputTokens', $parameters);
        self::assertNotContains('provider', $parameters);
        self::assertNotContains('model', $parameters);
    }

    public function test_request_cannot_be_created_without_a_payload_argument(): void
    {
        $this->expectException(\ArgumentCountError::class);

        new AiRequest;
    }
}
