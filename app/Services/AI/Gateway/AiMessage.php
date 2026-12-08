<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;

final readonly class AiMessage
{
    public function __construct(public AiMessageRole $role, public string $content)
    {
        if (trim($content) === '') {
            throw new InvalidArgumentException('AI message content must not be empty.');
        }
    }
}
