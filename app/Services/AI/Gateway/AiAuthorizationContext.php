<?php

namespace App\Services\AI\Gateway;

use InvalidArgumentException;
use LogicException;

final readonly class AiAuthorizationContext
{
    /** @param array<string, mixed> $claims */
    private function __construct(private array $claims, private string $signature) {}

    /**
     * Verify a signed context. AuthorizationService separately verifies that it issued the object.
     *
     * @param  array<string, mixed>  $claims
     */
    public static function fromSignedClaims(array $claims, string $signature): self
    {
        $secret = self::verificationSecret();
        if ($secret === null || ! hash_equals(hash_hmac('sha256', self::canonicalClaims($claims), $secret), $signature)) {
            throw new InvalidArgumentException('AI authorization proof is invalid.');
        }

        $requiredClaims = ['feature', 'operation', 'execution_kind', 'actor_type', 'actor_id', 'subject_ids', 'municipality_id', 'issued_at', 'expires_at', 'nonce', 'payload_hash', 'consent_evidence_hash', 'operation_parameters'];
        if (array_diff(array_keys($claims), $requiredClaims) !== [] || array_diff($requiredClaims, array_keys($claims)) !== []) {
            throw new InvalidArgumentException('AI authorization claims are invalid.');
        }

        foreach ($requiredClaims as $keyName) {
            if (! array_key_exists($keyName, $claims)) {
                throw new InvalidArgumentException('AI authorization claims are incomplete.');
            }
        }

        if (! is_string($claims['feature']) || AiFeature::tryFrom($claims['feature']) === null
            || ! is_string($claims['operation'])
            || ! is_string($claims['execution_kind']) || AiExecutionKind::tryFrom($claims['execution_kind']) === null
            || ! is_string($claims['actor_type']) || ! is_string($claims['actor_id'])
            || ! is_array($claims['subject_ids']) || ! array_is_list($claims['subject_ids'])
            || ! is_int($claims['issued_at']) || ! is_int($claims['expires_at'])
            || array_filter($claims['subject_ids'], static fn (mixed $id): bool => ! is_int($id) || $id < 1) !== []
            || ! (is_int($claims['municipality_id']) || $claims['municipality_id'] === null)
            || ! is_string($claims['nonce']) || ! is_string($claims['payload_hash'])
            || preg_match('/\A[0-9a-f]{64}\z/', $claims['payload_hash']) !== 1
            || ! is_string($claims['consent_evidence_hash'] ?? null)
            || preg_match('/\A[0-9a-f]{64}\z/', $claims['consent_evidence_hash']) !== 1
            || ! is_array($claims['operation_parameters'] ?? null)) {
            throw new InvalidArgumentException('AI authorization claims have invalid types.');
        }

        return new self($claims, $signature);
    }

    public function feature(): AiFeature
    {
        return AiFeature::tryFrom($this->claims['feature']) ?? throw new InvalidArgumentException('AI authorization feature is invalid.');
    }

    public function operation(): string
    {
        return $this->claims['operation'];
    }

    public function executionKind(): AiExecutionKind
    {
        return AiExecutionKind::tryFrom($this->claims['execution_kind'])
            ?? throw new InvalidArgumentException('AI authorization execution identity is invalid.');
    }

    public function actorType(): string
    {
        return $this->claims['actor_type'];
    }

    public function actorId(): string
    {
        return $this->claims['actor_id'];
    }

    /** @return list<int> */
    public function subjectIds(): array
    {
        return $this->claims['subject_ids'];
    }

    public function municipalityId(): ?int
    {
        return $this->claims['municipality_id'];
    }

    public function issuedAt(): int
    {
        return $this->claims['issued_at'];
    }

    public function expiresAt(): int
    {
        return $this->claims['expires_at'];
    }

    public function consentEvidenceHash(): string
    {
        return $this->claims['consent_evidence_hash'];
    }

    /** @return array<string, mixed> */
    public function operationParameters(): array
    {
        return $this->claims['operation_parameters'] ?? [];
    }

    public function isAuthentic(): bool
    {
        $secret = self::verificationSecret();

        return $secret !== null && hash_equals(hash_hmac('sha256', self::canonicalClaims($this->claims), $secret), $this->signature);
    }

    public function matchesPayload(AiAuthorizedPayload $payload): bool
    {
        return hash_equals($this->claims['payload_hash'], $payload->digest());
    }

    /** @param array<string, mixed> $claims */
    private static function canonicalClaims(array $claims): string
    {
        return AiRequestIntegrity::canonicalJson($claims);
    }

    private static function verificationSecret(): ?string
    {
        $secret = config('ai.authorization.signing_key');
        if (! AiAuthorizationSigningKey::isValid($secret)) {
            return null;
        }

        return $secret;
    }

    public function __serialize(): array
    {
        throw new LogicException('AI authorization contexts cannot be serialized.');
    }

    public function __clone(): void
    {
        throw new LogicException('AI authorization contexts cannot be cloned.');
    }

    /** @return array{feature: string, operation: string, expires_at: int} */
    public function __debugInfo(): array
    {
        return [
            'feature' => $this->claims['feature'],
            'operation' => $this->claims['operation'],
            'expires_at' => $this->claims['expires_at'],
        ];
    }
}
