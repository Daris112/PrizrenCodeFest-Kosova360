# AI gateway quota ledger operations

## Police Report translation activation flags

Police Report translation uses the dedicated OpenAI gateway operation. It does
not use the former local translation endpoint. Keep both flags false until a
separate activation is approved:

- `POLICE_REPORT_TRANSLATION_ENABLED` is the master feature flag.
- `POLICE_OPENAI_TRANSLATION_ENABLED` is the required provider-specific flag.

The deprecated `POLICE_LOCAL_TRANSLATION_ENABLED` remains a backward-compatible
alias for the master flag only when `POLICE_REPORT_TRANSLATION_ENABLED` is
unset. If both master names are present, the new name wins, including when it
is explicitly false. The legacy flag alone cannot activate OpenAI translation;
the provider-specific flag must also be explicitly true. Invalid or missing
boolean values resolve to false. Neither master flag changes Community Report
translation configuration or consent.

The v4 quota ledger is stored in the configured Laravel Redis cache store under
`ai-quota:reservation-ledger:v4`, including Laravel's cache key prefix. Every
ordinary reservation, commit, and release requires:

- `AI_QUOTA_LEDGER_PROVISIONED=true`;
- a valid deployed `AI_QUOTA_LEDGER_GENERATION` UUID;
- `AI_QUOTA_ROLLBACK_RISK_ACCEPTED=true`;
- a valid v4 Redis ledger with the same generation.

The rollback risk setting is an explicit operator acceptance of the residual
snapshot-rollback risk. It is false by default. No independent durable
monotonic authority currently exists in this application, so quota-backed AI
operations remain blocked unless an operator accepts that risk. The AI gateway
operation allowlist remains a separate control and must be approved separately.

The two security switches accept only boolean `true`/`false`, integer `1`/`0`,
or case-insensitive strings `true`/`false`, `1`/`0`, `yes`/`no`, and `on`/`off`
(surrounding whitespace is trimmed). Only true forms enable a switch. Missing,
empty, malformed, and unexpected values resolve to false. The config file
parses values before Laravel serializes the configuration cache, so cached
values remain booleans rather than raw environment strings.

Keep `AI_QUOTA_ROLLBACK_RISK_ACCEPTED=false` unless an authorized operator
deliberately accepts the residual snapshot rollback risk. A coordinated rollback
of Redis state and deployment configuration can restore an older permissive
generation and settings; this application has no independent monotonic
authority to detect that scenario.

## First-time provisioning

1. Keep gateway operations disabled. Select a new random UUID for
   `AI_QUOTA_LEDGER_GENERATION` and deploy it to every worker with
   `AI_QUOTA_LEDGER_PROVISIONED=false`.
2. From a restricted production operator shell, run
   `php artisan ai:quota-ledger:provision` once.
3. Review the safe `AI quota ledger operator action` log event for success.
   Provisioning uses Redis `SET NX` and fails if the key already exists.
4. Deploy `AI_QUOTA_LEDGER_PROVISIONED=true` consistently to all workers.
   Keep `AI_QUOTA_ROLLBACK_RISK_ACCEPTED=false` unless the residual limitation
   below has been explicitly accepted by the operator.
5. A separate approved change is required before enabling any gateway
   operation.

Ordinary application requests have no provisioning method and cannot initialize
or repair the ledger. The provision and recovery commands reject non-console
execution. Their authorization boundary is production shell access: restrict
that access to authorized operators and audit command execution. The commands
also emit application log events containing only operation, timestamp,
generation identifier, and outcome. They do not log ledger contents or
credentials. These are ordinary Laravel logs unless an external durable,
tamper-resistant logging destination is configured. Production shell access
must be restricted to authorized operators and audited.

## Recovery after loss or corruption

Keep gateway operations disabled and set `AI_QUOTA_LEDGER_PROVISIONED=false` on
all workers. Investigate the Redis event first. Restore a trusted ledger backup
with its original generation if possible. If a reset is approved, choose a new
generation UUID and run
`php artisan ai:quota-ledger:recover <previous-generation-uuid>` from the
restricted operator shell. Confirm the interactive prompt. Recovery rejects
an invalid or unchanged generation and, when a parseable ledger is present,
requires its generation to match the declared previous generation. When the
ledger is missing, the previous generation cannot be verified from Redis; the
operator's explicit attestation is required. Review the recovery log event,
then deploy the new generation and `AI_QUOTA_LEDGER_PROVISIONED=true` to every
worker. Recovery creates empty quota windows and may reset active usage.

Do not invoke recovery automatically at startup or from a web request. A
failed, missing, malformed, mismatched, or unsupported Redis ledger remains
blocked until a deliberate restore or recovery. A Redis error or unsupported
cache store also blocks the operation.

## Clock and bucket invariants

Lua reservation, commit, and release scripts read Redis `TIME`; they do not
accept worker timestamps. The reservation script uses one Redis timestamp to
derive all four bucket identifiers and expiration instants. Minute windows use
Unix epoch minutes and daily windows use Unix epoch days (UTC). The same
primary's time is authoritative across workers. Keep Redis server clocks
synchronized with a trusted time source. Application worker clock skew does not
split the quota windows.

Every stored bucket must have a strictly positive JSON integer `count` and a
positive JSON integer `expires_at`, both within Lua's exact integer range.
Numeric strings, fractions, zero, negatives, missing fields, and values above
the safe-integer limit fail closed; scripts do not normalize them. Reservation
bucket lists must contain exactly four unique, contiguous nonempty strings.
Empty buckets
are removed when a refund reaches zero. Reservations are written atomically
with all global and feature/actor counters. Expired pending reservations are
refunded once; each provider attempt has its own reservation. Provider attempts
are committed before transmission and remain counted on provider failure.

## Redis deployment requirements

These are operational requirements, not properties verified by application
source:

- Every worker must share the same Redis primary, logical database, cache
  store, and key prefix. A mismatch can split quota accounting.
- Use an eviction policy that does not evict quota state (`noeviction`) and
  monitor capacity. Capacity errors must fail closed.
- Configure and monitor persistence for the required recovery point. AOF/RDB
  settings and replication acknowledgements must match the durability target.
  Asynchronous replication/failover can lose acknowledged reservations.
- Lua must be enabled. The application needs Redis `EVAL` access to the
  prefixed ledger key; scripts use `GET`, `SET`, and `TIME` internally. The
  provisioning commands also use `EVAL` with `SET NX` or `SET`.
- Restrict production shell access to operators. The commands use the
  application's configured cache connection; separate operator Redis
  credentials are not currently implemented. ACLs must allow the required
  script commands while limiting key access to the application's quota/cache
  namespace as appropriate.
- Redis server clocks must be synchronized. Worker clocks are not used for
  quota-window IDs, but Redis time controls all quota boundaries and reservation
  expiry.
- Redis integration tests require both `AI_QUOTA_LEDGER_TEST_REDIS=1` and
  `AI_QUOTA_TEST_REDIS_DISPOSABLE=1`, plus explicit host, port, and database
  values. Test code rejects endpoints matching configured default/cache Redis.
  Hostname and logical database checks cannot prove an endpoint is disposable
  merely because its address was explicitly configured; operators must supply a
  dedicated disposable instance with no production data.

The application does not independently verify that all workers share the same
Redis endpoint/database/prefix, that persistence and replication meet the
required durability target, or that the server uses `noeviction`. Operators
must verify and monitor these deployment properties.

The code detects a missing ledger, malformed data, a different schema version,
and a generation mismatch. It does **not** detect restoration of an older but
valid snapshot carrying the same generation, or validly shaped counter edits by
a Redis writer. Redis-only hashes or integrity metadata would roll back with
the snapshot and are not a remedy. `AI_QUOTA_ROLLBACK_RISK_ACCEPTED` therefore
keeps quota operations disabled by default until the residual risk is
deliberately accepted.

A coordinated rollback of both Redis data and deployment configuration can
restore an older generation and permissive switch values, undermining the
generation safeguard. Redis persistence, replication and failover behavior,
eviction policy, and access control are operator responsibilities that require
ongoing monitoring. The application cannot independently detect same-generation
snapshot rollback. Ordinary Laravel logs are not an independent tamper-proof
audit system; use a separate durable logging destination when that assurance is
required.

## Independent rollback authority proposal

Complete rollback detection requires an independently administered durable
monotonic authority outside Redis and outside Redis's backup/failover domain.
The authority must issue and retain a monotonically increasing revision for
each ledger mutation. Ordinary operations must compare the ledger revision with
the authority revision before allowing provider execution. A safe protocol
must fail closed if a revision is stale, unavailable, or advanced without its
matching Redis mutation; this can cause temporary unavailability after a crash
between the two writes. Recovery requires a separately approved next revision.
No such authority exists in the current project, and no MySQL or new external
service dependency is introduced here.
