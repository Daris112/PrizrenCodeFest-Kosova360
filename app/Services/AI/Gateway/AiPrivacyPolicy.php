<?php

namespace App\Services\AI\Gateway;

use Illuminate\Support\Facades\Log;

final class AiPrivacyPolicy implements AiPrivacyPolicyContract
{
    public function __construct(private AiAuthorizationService $authorization) {}

    public function authorize(AiRequest $request): void
    {
        $enabledOperations = config('ai.gateway.enabled_operations', []);
        $operation = $request->payload->authorization()->operation();
        if (! is_array($enabledOperations) || ! in_array($operation, $enabledOperations, true)) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        try {
            $this->authorization->authorize($request->payload);
        } catch (AiProviderException $exception) {
            throw $exception;
        } catch (\Throwable) {
            Log::warning('AI authorization verification failed closed.', [
                'feature' => $request->feature->value,
                'operation' => $request->payload->authorization()->operation(),
            ]);

            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }
    }
}
