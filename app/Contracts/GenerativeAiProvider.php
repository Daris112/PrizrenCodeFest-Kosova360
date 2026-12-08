<?php

namespace App\Contracts;

use App\Services\AI\Gateway\AiProviderContext;
use App\Services\AI\Gateway\AiRequest;
use App\Services\AI\Gateway\AiResponse;

interface GenerativeAiProvider
{
    public function generate(AiRequest $request, AiProviderContext $context): AiResponse;
}
