<?php

namespace App\Services\AI\Gateway;

use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reserves one external provider transmission attempt. Failed transmissions
 * remain counted. A reservation is refunded only when final authorization
 * prevents transmission. One Redis Lua script updates the shared ledger atomically.
 */
class AiQuotaLimiter
{
    private const LEDGER_KEY = 'ai-quota:reservation-ledger:v4';

    private const LEDGER_TTL_SECONDS = 259200;

    private const VALIDATION_HELPERS = <<<'LUA'
local MAX_SAFE_INTEGER = 99999999999999
local function safeInteger(value, minimum)
    return type(value) == 'number' and value == value and value % 1 == 0
        and value >= minimum and value <= MAX_SAFE_INTEGER
end
local function decimal(value, minimum, maximum)
    if type(value) ~= 'string' or not string.match(value, '^%d+$') then return nil end
    local number = tonumber(value)
    if not number or number % 1 ~= 0 or number < minimum or number > maximum then return nil end
    return number
end
local function argumentInteger(value, minimum, maximum)
    return decimal(value, minimum, maximum)
end
local function validatedRedisTime(value)
    if type(value) ~= 'table' then return nil end
    local count = 0
    for key in pairs(value) do
        if type(key) ~= 'number' or key % 1 ~= 0 or key < 1 or key > 2 then return nil end
        count = count + 1
    end
    if count ~= 2 then return nil end
    local seconds = decimal(value[1], 1, MAX_SAFE_INTEGER)
    local micros = decimal(value[2], 0, 999999)
    if not seconds or not micros then return nil end
    return seconds
end
local function validBucketKeys(keys)
    if type(keys) ~= 'table' then return false end
    local count = 0
    for key, value in pairs(keys) do
        if type(key) ~= 'number' or key % 1 ~= 0 or key < 1 or key > 4
            or type(value) ~= 'string' or value == '' then return false end
        count = count + 1
    end
    if count ~= 4 then return false end
    for index = 1, 4 do
        if type(keys[index]) ~= 'string' then return false end
        for prior = 1, index - 1 do
            if keys[index] == keys[prior] then return false end
        end
    end
    local minuteWindow = string.match(keys[1], '^global:minute:(%d+)$')
    local dayWindow = string.match(keys[2], '^global:daily:(%d+)$')
    local featureMinute, minuteAgain, actorMinute = string.match(keys[3], '^feature:([a-z_]+):minute:(%d+):([0-9a-f]+)$')
    local featureDay, dayAgain, actorDay = string.match(keys[4], '^feature:([a-z_]+):daily:(%d+):([0-9a-f]+)$')
    if not minuteWindow or not dayWindow or not featureMinute or not featureDay
        or minuteWindow ~= minuteAgain or dayWindow ~= dayAgain or featureMinute ~= featureDay
        or actorMinute ~= actorDay or #actorMinute ~= 64 then return false end
    local minute = decimal(minuteWindow, 0, MAX_SAFE_INTEGER)
    local day = decimal(dayWindow, 0, MAX_SAFE_INTEGER)
    if not minute or not day or math.floor(minute / 1440) ~= day then return false end
    return true
end
local function canRefund(bucketKeys, buckets, now)
    for index = 1, 4 do
        local bucket = buckets[bucketKeys[index]]
        if not bucket or not safeInteger(bucket.count, 1) then return false end
    end
    return true
end
local function validLedgerBuckets(buckets)
    for key, bucket in pairs(buckets) do
        if type(key) ~= 'string' then return false end
        if type(bucket) ~= 'table' or not safeInteger(bucket.count, 1)
            or not safeInteger(bucket.expires_at, 1) then return false end
        local minute = string.match(key, '^global:minute:(%d+)$')
        local actor
        if not minute then
            minute, actor = string.match(key, '^feature:[a-z_]+:minute:(%d+):([0-9a-f]+)$')
        end
        local day = string.match(key, '^global:daily:(%d+)$')
        if not day then
            local dayActor
            day, dayActor = string.match(key, '^feature:[a-z_]+:daily:(%d+):([0-9a-f]+)$')
            actor = actor or dayActor
        end
        local window = minute and decimal(minute, 0, MAX_SAFE_INTEGER)
            or (day and decimal(day, 0, MAX_SAFE_INTEGER))
        local width = minute and 60 or (day and 86400 or nil)
        if not window or not width or window > math.floor(MAX_SAFE_INTEGER / width) - 1
            or (actor and #actor ~= 64)
            or bucket.expires_at ~= (window + 1) * width then return false end
    end
    return true
end
local function quotaWindow(now, width)
    if not safeInteger(now, 1) or not safeInteger(width, 1) then return nil end
    local identifier = math.floor(now / width)
    if identifier > math.floor(MAX_SAFE_INTEGER / width) - 1 then return nil end
    local expiration = (identifier + 1) * width
    if not safeInteger(expiration, 1) then return nil end
    return identifier, expiration
end
local function validReservations(reservations)
    for key, item in pairs(reservations) do
        if type(key) ~= 'string' or key == '' then return false end
        if type(item) ~= 'table' or not safeInteger(item.expires_at, 1)
            or not validBucketKeys(item.bucket_keys)
            or (item.status ~= 'pending' and item.status ~= 'committed' and item.status ~= 'released') then
            return false
        end
    end
    return true
end
LUA;

    private const RESERVE_SCRIPT = self::VALIDATION_HELPERS.<<<'LUA'

redis.replicate_commands()
-- 1 persists a reservation, 0 rejects configured limits, and -1 fails closed for invalid ledger,
-- arguments, time, reservation state, or a Redis SET error handled with pcall.
local raw = redis.call('GET', KEYS[1])
if not raw then
    return -1
end
local ok, ledger = pcall(cjson.decode, raw)
if not ok or type(ledger) ~= 'table' or ledger.version ~= 4
    or ledger.generation ~= ARGV[3] or type(ledger.buckets) ~= 'table'
    or type(ledger.reservations) ~= 'table' then
    return -1
end
if not validLedgerBuckets(ledger.buckets) or not validReservations(ledger.reservations) then return -1 end

local redisTime = redis.call('TIME')
local now = validatedRedisTime(redisTime)
if not now then return -1 end

local ttl = argumentInteger(ARGV[1], 1, MAX_SAFE_INTEGER)
local reservationId = ARGV[2]
local generation = ARGV[3]
local feature = ARGV[4]
local actorKey = ARGV[5]
if not ttl or not reservationId or reservationId == ''
    or generation ~= ledger.generation or not feature or feature == ''
    or not actorKey or actorKey == '' then
    return -1
end

local minuteWindow, minuteExpiresAt = quotaWindow(now, 60)
local dayWindow, dayExpiresAt = quotaWindow(now, 86400)
if not minuteWindow or not dayWindow then return -1 end
if now > MAX_SAFE_INTEGER - 15 then return -1 end
local reservationExpiresAt = now + 15
if not safeInteger(reservationExpiresAt, 1) or ledger.reservations[reservationId] then return -1 end
if #ARGV ~= 9 then
    return -1
end
local bucketArguments = {
    'global:minute:' .. tostring(minuteWindow), ARGV[6], tostring(minuteExpiresAt),
    'global:daily:' .. tostring(dayWindow), ARGV[7], tostring(dayExpiresAt),
    'feature:' .. feature .. ':minute:' .. tostring(minuteWindow) .. ':' .. actorKey, ARGV[8], tostring(minuteExpiresAt),
    'feature:' .. feature .. ':daily:' .. tostring(dayWindow) .. ':' .. actorKey, ARGV[9], tostring(dayExpiresAt),
}

for reservationId, reservation in pairs(ledger.reservations) do
    if reservation.status == 'pending' and reservation.expires_at <= now then
        if not canRefund(reservation.bucket_keys, ledger.buckets, now) then return -1 end
        for _, bucketKey in ipairs(reservation.bucket_keys) do
            local bucket = ledger.buckets[bucketKey]
            if bucket.expires_at > now then
                bucket.count = math.max(0, bucket.count - 1)
                if bucket.count == 0 then
                    ledger.buckets[bucketKey] = nil
                end
            end
        end
        ledger.reservations[reservationId] = nil
    end
end

for bucketKey, bucket in pairs(ledger.buckets) do
    if bucket.expires_at <= now then
        ledger.buckets[bucketKey] = nil
    end
end

for argumentIndex = 1, #bucketArguments, 3 do
    local bucketKey = bucketArguments[argumentIndex]
    local limit = argumentInteger(bucketArguments[argumentIndex + 1], 1, MAX_SAFE_INTEGER)
    local expiresAt = argumentInteger(bucketArguments[argumentIndex + 2], 1, MAX_SAFE_INTEGER)
    local bucket = ledger.buckets[bucketKey]
    local count = bucket and bucket.count or 0

    if not safeInteger(limit, 1) or not safeInteger(expiresAt, 1)
        or (bucket and not safeInteger(bucket.count, 1)) or count >= limit then
        return 0
    end
    if count >= MAX_SAFE_INTEGER then return -1 end
end

local reservationBuckets = {}
for argumentIndex = 1, #bucketArguments, 3 do
    local bucketKey = bucketArguments[argumentIndex]
    local limit = argumentInteger(bucketArguments[argumentIndex + 1], 1, MAX_SAFE_INTEGER)
    local expiresAt = argumentInteger(bucketArguments[argumentIndex + 2], 1, MAX_SAFE_INTEGER)
    local bucket = ledger.buckets[bucketKey]
    local count = bucket and bucket.count or 0
    ledger.buckets[bucketKey] = { count = count + 1, expires_at = expiresAt }
    table.insert(reservationBuckets, bucketKey)
end

ledger.reservations[reservationId] = {
    bucket_keys = reservationBuckets,
    expires_at = reservationExpiresAt,
    status = 'pending',
}

local result = redis.pcall('SET', KEYS[1], cjson.encode(ledger), 'EX', ttl)
if type(result) == 'table' and result.err then
    return -1
end

return 1
LUA;

    private const COMMIT_SCRIPT = self::VALIDATION_HELPERS.<<<'LUA'

redis.replicate_commands()
local raw = redis.call('GET', KEYS[1])
if not raw then
    return -1
end
local ok, ledger = pcall(cjson.decode, raw)
if not ok or type(ledger) ~= 'table' or ledger.version ~= 4
    or ledger.generation ~= ARGV[3] or type(ledger.buckets) ~= 'table'
    or type(ledger.reservations) ~= 'table' then
    return -1
end
if not validLedgerBuckets(ledger.buckets) or not validReservations(ledger.reservations) then return -1 end

local redisTime = redis.call('TIME')
local now = validatedRedisTime(redisTime)
if not now then return -1 end
local reservationId = ARGV[1]
local ttl = argumentInteger(ARGV[2], 1, MAX_SAFE_INTEGER)
if not ttl or ARGV[3] ~= ledger.generation then
    return -1
end
local reservation = ledger.reservations[reservationId]
if not reservation or reservation.status ~= 'pending' then
    return 0
end

if reservation.expires_at <= now then
    if not canRefund(reservation.bucket_keys, ledger.buckets, now) then return -1 end
    for _, bucketKey in ipairs(reservation.bucket_keys) do
        local bucket = ledger.buckets[bucketKey]
        if bucket.expires_at > now then
            bucket.count = math.max(0, bucket.count - 1)
            if bucket.count == 0 then
                ledger.buckets[bucketKey] = nil
            end
        end
    end
    ledger.reservations[reservationId] = nil
    local result = redis.pcall('SET', KEYS[1], cjson.encode(ledger), 'EX', ttl)
    if type(result) == 'table' and result.err then
        return -1
    end

    return 0
end

if not canRefund(reservation.bucket_keys, ledger.buckets, now) then return -1 end

reservation.status = 'committed'
local result = redis.pcall('SET', KEYS[1], cjson.encode(ledger), 'EX', ttl)
if type(result) == 'table' and result.err then
    return -1
end

return 1
LUA;

    private const RELEASE_SCRIPT = self::VALIDATION_HELPERS.<<<'LUA'

redis.replicate_commands()
local raw = redis.call('GET', KEYS[1])
if not raw then
    return -1
end
local ok, ledger = pcall(cjson.decode, raw)
if not ok or type(ledger) ~= 'table' or ledger.version ~= 4
    or ledger.generation ~= ARGV[3] or type(ledger.buckets) ~= 'table'
    or type(ledger.reservations) ~= 'table' then
    return -1
end
if not validLedgerBuckets(ledger.buckets) or not validReservations(ledger.reservations) then return -1 end

local redisTime = redis.call('TIME')
local now = validatedRedisTime(redisTime)
if not now then return -1 end
local reservationId = ARGV[1]
local ttl = argumentInteger(ARGV[2], 1, MAX_SAFE_INTEGER)
if not ttl or ARGV[3] ~= ledger.generation then
    return -1
end
local reservation = ledger.reservations[reservationId]
if not reservation or reservation.status ~= 'pending' then
    return 0
end

if not canRefund(reservation.bucket_keys, ledger.buckets, now) then return -1 end
for _, bucketKey in ipairs(reservation.bucket_keys) do
    local bucket = ledger.buckets[bucketKey]
    if bucket.expires_at > now then
        bucket.count = math.max(0, bucket.count - 1)
        if bucket.count == 0 then
            ledger.buckets[bucketKey] = nil
        end
    end
end
reservation.status = 'released'

local result = redis.pcall('SET', KEYS[1], cjson.encode(ledger), 'EX', ttl)
if type(result) == 'table' and result.err then
    return -1
end

return 1
LUA;

    public function __construct(private Factory $cacheFactory) {}

    public function consume(AiAuthorizationContext $context, ?string $correlationId = null): string
    {
        $this->assertProvisioned();
        $generation = $this->configuredGeneration();
        $feature = $context->feature()->value;
        $correlationId = is_string($correlationId)
            && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $correlationId) === 1
            ? strtolower($correlationId)
            : (string) Str::uuid();
        $operation = preg_match('/\A[a-z_]{1,64}\z/', $context->operation()) === 1
            ? $context->operation()
            : 'unknown';
        $actorKey = hash('sha256', $context->executionKind()->value.':'.$context->actorId());
        $reservationId = (string) Str::uuid();
        $arguments = [
            (string) self::LEDGER_TTL_SECONDS,
            $reservationId,
            $generation,
            $feature,
            $actorKey,
            (string) config('ai.limits.requests_per_minute', 10),
            (string) config('ai.limits.daily_requests', 100),
            (string) config("ai.features.{$feature}.requests_per_minute", config('ai.limits.requests_per_minute', 10)),
            (string) config("ai.features.{$feature}.daily_requests", config('ai.limits.daily_requests', 100)),
        ];

        $result = $this->runScript(self::RESERVE_SCRIPT, $arguments, $operation, $correlationId);

        if ($result === 1) {
            return $reservationId;
        }

        if ($result === 0) {
            Log::log('notice', 'AI quota reservation was rejected.', [
                'failure_category' => 'quota_rejected',
                'script_return_code' => $result,
                'operation' => $operation,
                'correlation_id' => $correlationId,
            ]);

            throw new AiProviderException(AiFailureCategory::RateLimited);
        }

        $failureCategory = $result === -1 ? 'script_safety_rejection' : 'unexpected_script_return';
        Log::log('error', 'AI quota reservation returned an unexpected result.', [
            'failure_category' => $failureCategory,
            'script_return_code' => is_int($result) ? $result : null,
            'operation' => $operation,
            'correlation_id' => $correlationId,
        ]);

        throw new AiProviderException(AiFailureCategory::RateLimited);
    }

    public function commit(string $reservationId): void
    {
        $this->assertProvisioned();
        $result = (int) $this->runScript(self::COMMIT_SCRIPT, [
            $reservationId,
            (string) self::LEDGER_TTL_SECONDS,
            $this->configuredGeneration(),
        ]);

        if ($result !== 1) {
            throw new AiProviderException(AiFailureCategory::RateLimited);
        }
    }

    public function release(string $reservationId): void
    {
        $this->assertProvisioned();
        $result = (int) $this->runScript(self::RELEASE_SCRIPT, [
            $reservationId,
            (string) self::LEDGER_TTL_SECONDS,
            $this->configuredGeneration(),
        ]);

        if ($result !== 1) {
            throw new AiProviderException(AiFailureCategory::RateLimited);
        }
    }

    /** @param list<string> $arguments */
    private function runScript(
        string $script,
        array $arguments,
        ?string $operation = null,
        ?string $correlationId = null,
    ): mixed {
        try {
            $store = $this->redisStore();

            $result = $store->connection()->eval(
                $script,
                1,
                $store->getPrefix().self::LEDGER_KEY,
                ...$arguments,
            );

            return $result;
        } catch (AiProviderException $exception) {
            if ($operation !== null && $correlationId !== null) {
                Log::log('error', 'AI quota reservation backend was unavailable.', [
                    'failure_category' => 'reservation_backend_unavailable',
                    'exception_class' => $exception::class,
                    'operation' => $operation,
                    'correlation_id' => $correlationId,
                ]);
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($operation !== null && $correlationId !== null) {
                Log::log('error', 'AI quota reservation failed during Redis execution.', [
                    'failure_category' => 'redis_execution_error',
                    'exception_class' => $exception::class,
                    'operation' => $operation,
                    'correlation_id' => $correlationId,
                ]);
            }

            throw new AiProviderException(AiFailureCategory::RateLimited);
        }
    }

    private function redisStore(): RedisStore
    {
        $store = $this->cacheFactory->store()->getStore();
        if (! $store instanceof RedisStore) {
            throw new AiProviderException(AiFailureCategory::RateLimited);
        }

        return $store;
    }

    private function configuredGeneration(): string
    {
        $generation = config('ai.quota_ledger_generation');
        if (! is_string($generation) || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $generation)) {
            throw new AiProviderException(AiFailureCategory::RateLimited);
        }

        return strtolower($generation);
    }

    private function assertProvisioned(): void
    {
        if (config('ai.quota_ledger_provisioned', false) !== true
            || config('ai.quota_rollback_risk_accepted', false) !== true) {
            throw new AiProviderException(AiFailureCategory::RateLimited);
        }
    }
}
