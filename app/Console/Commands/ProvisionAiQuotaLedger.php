<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Factory;
use Throwable;

class ProvisionAiQuotaLedger extends Command
{
    use Concerns\InteractsWithAiQuotaLedger;

    private const LEDGER_KEY = 'ai-quota:reservation-ledger:v4';

    protected $signature = 'ai:quota-ledger:provision';

    protected $description = 'Explicitly initialize the AI gateway Redis quota ledger.';

    private const PROVISION_SCRIPT = <<<'LUA'
local existing = redis.call('GET', KEYS[1])
if existing then
    return 0
end
return redis.call('SET', KEYS[1], ARGV[1], 'EX', ARGV[2], 'NX') and 1 or 0
LUA;

    public function handle(Factory $cacheFactory): int
    {
        $generation = is_string(config('ai.quota_ledger_generation'))
            ? config('ai.quota_ledger_generation')
            : null;

        try {
            if (! app()->runningInConsole()) {
                throw new \InvalidArgumentException('Ledger provisioning is available only through the CLI.');
            }
            if (config('ai.quota_ledger_provisioned', false) !== false) {
                throw new \InvalidArgumentException('Provisioning marker must be false.');
            }

            $generation = $this->generation();
            $this->initializeLedger($cacheFactory, $generation);
        } catch (Throwable) {
            $this->auditOutcome('provision', $generation, 'failed');
            $this->error('Quota ledger initialization failed. Verify the provisioning marker, generation, and Redis availability.');

            return self::FAILURE;
        }

        $this->auditOutcome('provision', $generation, 'succeeded');
        $this->info('Quota ledger initialized. Keep gateway operations disabled until the provisioned marker is deployed.');

        return self::SUCCESS;
    }

    private function initializeLedger(Factory $cacheFactory, string $generation): void
    {
        $store = $this->redisStore($cacheFactory);
        $ledger = json_encode([
            'version' => 4,
            'generation' => $generation,
            'buckets' => new \stdClass,
            'reservations' => new \stdClass,
        ], JSON_THROW_ON_ERROR);
        $result = (int) $store->connection()->eval(
            self::PROVISION_SCRIPT,
            1,
            $store->getPrefix().self::LEDGER_KEY,
            $ledger,
            '259200',
        );

        if ($result !== 1) {
            throw new \InvalidArgumentException('Quota ledger already exists or initialization was rejected.');
        }
    }
}
