<?php

namespace App\Services\AI\Gateway;

interface AiPrivacyPolicyContract
{
    public function authorize(AiRequest $request): void;
}
