<?php

namespace App\Services\AI\Gateway;

enum AiExecutionKind: string
{
    case AuthenticatedUser = 'authenticated_user';
    case QueuedJob = 'queued_job';
    case ApprovedSystemOperation = 'approved_system_operation';
}
