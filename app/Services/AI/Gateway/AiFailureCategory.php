<?php

namespace App\Services\AI\Gateway;

enum AiFailureCategory: string
{
    case Authentication = 'authentication';
    case InsufficientCredits = 'insufficient_credits';
    case InsufficientData = 'insufficient_data';
    case RateLimited = 'rate_limited';
    case TemporaryFailure = 'temporary_failure';
    case ConnectionTimeout = 'connection_timeout';
    case InvalidResponse = 'invalid_response';
    case Blocked = 'blocked';
    case BudgetExhausted = 'budget_exhausted';
    case PolicyDenied = 'policy_denied';
    case InvalidRequest = 'invalid_request';
    case Configuration = 'configuration';
}
