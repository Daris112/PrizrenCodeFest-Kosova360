<?php

namespace App\Providers;

use App\Contracts\AssistantProvider;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiPrivacyPolicy;
use App\Services\AI\Gateway\AiPrivacyPolicyContract;
use App\Services\AI\Gateway\AiProviderFactory;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\GatewayMigrationPendingAssistantProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AssistantProvider::class, GatewayMigrationPendingAssistantProvider::class);
        $this->app->singleton(AiExecutionIdentityRegistry::class);
        $this->app->singleton(AiAuthorizationService::class);
        $this->app->bind(AiPrivacyPolicyContract::class, AiPrivacyPolicy::class);
        $this->app->singleton(AiProviderFactory::class);
        $this->app->singleton(AiQuotaLimiter::class);
        $this->app->singleton(AiGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('intelligence', static function (Request $request): Limit {
            $principal = $request->user()?->id ?? hash('sha256', $request->ip().'|'.$request->session()->getId());

            return Limit::perMinute(max(1, (int) config('ai.limits.requests_per_minute', 10)))
                ->by('intelligence:'.$principal)
                ->response(static function (Request $request, array $headers): JsonResponse {
                    $message = __('intelligence.rate_limited');
                    $retryAfter = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null;

                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'kind' => 'error',
                        'error' => [
                            'code' => 'rate_limited',
                            'message' => $message,
                            'retryable' => true,
                            'retry_after' => $retryAfter,
                            'provider_status' => null,
                        ],
                    ], 429, $headers);
                });
        });

        RateLimiter::for('duplicate-suggestions', static function (Request $request): Limit {
            return Limit::perMinute(8)->by('duplicate-suggestions:'.$request->user()?->id);
        });
    }
}
