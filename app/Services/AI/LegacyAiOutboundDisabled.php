<?php

namespace App\Services\AI;

final class LegacyAiOutboundDisabled extends AssistantProviderException
{
    public function __construct()
    {
        parent::__construct(
            category: 'legacy_outbound_disabled',
            retryable: true,
            httpStatus: null,
            retryAfterSeconds: null,
            durationMilliseconds: 0,
            attemptCount: 0,
            diagnosticMessage: 'Legacy AI outbound requests are temporarily disabled.',
        );
    }
}
