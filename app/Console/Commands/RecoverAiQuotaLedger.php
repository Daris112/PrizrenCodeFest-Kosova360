<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Factory;
use Throwable;

class RecoverAiQuotaLedger extends Command
{
    use Concerns\InteractsWithAiQuotaLedger;

    private const LEDGER_KEY = 'ai-quota:reservation-ledger:v4';

    protected $signature = 'ai:quota-ledger:recover {previous_generation}';

    protected $description = 'Explicitly recover or reset the AI gateway Redis quota ledger after generation rotation.';

    private const RECOVER_SCRIPT = <<<'LUA'
local raw = redis.call('GET', KEYS[1])
if raw then
    local ok, existing = pcall(cjson.decode, raw)
    local incomingOk, incoming = pcall(cjson.decode, ARGV[1])
    if ok and incomingOk and type(existing) == 'table' and type(incoming) == 'table' then
        if existing.generation == incoming.generation
            or existing.generation ~= ARGV[3] then
            return 0
        end
    end
end
return redis.call('SET', KEYS[1], ARGV[1], 'EX', ARGV[2]) and 1 or 0
LUA;

    public function handle(Factory $cacheFactory): int
    {
        $generation = is_string(config('ai.quota_ledger_generation'))
            ? config('ai.quota_ledger_generation')
            : null;
        $previousGeneration = (string) $this->argument('previous_generation');

        try {
            if (! app()->runningInConsole()) {
                throw new \InvalidArgumentException('Ledger recovery is available only through the CLI.');
            }
            if (config('ai.quota_ledger_provisioned', false) !== false) {
                throw new \InvalidArgumentException('Provisioning marker must be false during recovery.');
            }

            $generation = $this->generation();
            if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $previousGeneration)
                || strtolower($previousGeneration) === $generation) {
                throw new \InvalidArgumentException('Recovery requires a different valid previous generation.');
            }

            if (! $this->confirm('This resets quota counters. Confirm the previous generation and approve recovery?')) {
                throw new \InvalidArgumentException('Recovery was not confirmed.');
            }

            $this->recover($cacheFactory, $generation, strtolower($previousGeneration));
        } catch (Throwable) {
            $this->auditOutcome('recover', $generation, 'failed');
            $this->error('Quota ledger recovery failed. Verify the generation rotation, confirmation, and Redis availability.');

            return self::FAILURE;
        }

        $this->auditOutcome('recover', $generation, 'succeeded');
        $this->info('Quota ledger was reset under the new generation. Keep gateway operations disabled until reviewed.');

        return self::SUCCESS;
    }

    private function recover(Factory $cacheFactory, string $generation, string $previousGeneration): void
    {
        $store = $this->redisStore($cacheFactory);
        $ledger = json_encode([
            'version' => 4,
            'generation' => $generation,
            'buckets' => new \stdClass,
            'reservations' => new \stdClass,
        ], JSON_THROW_ON_ERROR);
        $result = (int) $store->connection()->eval(
            self::RECOVER_SCRIPT,
            1,
            $store->getPrefix().self::LEDGER_KEY,
            $ledger,
            '259200',
            $previousGeneration,
        );

        if ($result !== 1) {
            throw new \InvalidArgumentException('Ledger state does not match the declared previous generation.');
        }
    }
}
