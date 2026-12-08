<?php

namespace App\Services\AI;

use App\Contracts\AssistantProvider;

/**
 * Keeps unmigrated feature call sites fail-closed until they issue authorized gateway requests.
 */
final class GatewayMigrationPendingAssistantProvider implements AssistantProvider
{
    public function reply(array $messages, string $systemInstruction): array
    {
        throw new AssistantProviderException(
            category: 'configuration',
            retryable: false,
            httpStatus: null,
            retryAfterSeconds: null,
            durationMilliseconds: 0,
            attemptCount: 0,
            diagnosticMessage: 'This AI feature is not yet connected to the authorized AI gateway.',
        );
    }
}
