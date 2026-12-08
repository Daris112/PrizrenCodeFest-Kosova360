<?php

namespace App\Services\AI\Gateway;

enum AiFinishStatus: string
{
    case Complete = 'complete';
    case Length = 'length';
    case Blocked = 'blocked';
    case Other = 'other';
}
