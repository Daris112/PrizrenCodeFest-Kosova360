<?php

namespace App\Services\AI\Gateway;

enum AiMessageRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
