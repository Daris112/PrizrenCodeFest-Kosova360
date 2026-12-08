<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

trait InteractsWithAiQuotaLedger
{
    protected function generation(): string
    {
        $generation = config('ai.quota_ledger_generation');
        if (! is_string($generation) || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $generation)) {
            throw new InvalidArgumentException('Quota ledger generation is invalid.');
        }

        return strtolower($generation);
    }

    protected function redisStore(Factory $cacheFactory): RedisStore
    {
        $store = $cacheFactory->store()->getStore();
        if (! $store instanceof RedisStore) {
            throw new InvalidArgumentException('The configured cache store does not support Redis scripts.');
        }

        return $store;
    }

    protected function auditOutcome(string $operation, ?string $generation, string $outcome): void
    {
        Log::notice('AI quota ledger operator action', [
            'operation' => $operation,
            'timestamp' => now()->toIso8601String(),
            'generation' => $generation,
            'outcome' => $outcome,
        ]);
    }
}
