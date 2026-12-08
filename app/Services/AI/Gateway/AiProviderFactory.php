<?php

namespace App\Services\AI\Gateway;

use App\Contracts\GenerativeAiProvider;
use Illuminate\Contracts\Container\Container;

class AiProviderFactory
{
    public function __construct(private Container $container) {}

    public function make(AiRequest $request): GenerativeAiProvider
    {
        return match ($request->provider()) {
            'openai' => $this->container->make(OpenAiProvider::class),
            default => throw new AiProviderException(AiFailureCategory::Configuration),
        };
    }
}
