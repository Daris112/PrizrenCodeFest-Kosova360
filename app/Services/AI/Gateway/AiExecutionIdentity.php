<?php

namespace App\Services\AI\Gateway;

final readonly class AiExecutionIdentity
{
    public function __construct(
        public AiExecutionKind $kind,
        public string $actorId,
        public string $operation,
    ) {}
}
