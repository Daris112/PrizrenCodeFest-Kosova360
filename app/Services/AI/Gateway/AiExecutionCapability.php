<?php

namespace App\Services\AI\Gateway;

use LogicException;

final readonly class AiExecutionCapability
{
    /** @param array<string, int|string> $claims */
    public function __construct(private array $claims, private string $signature) {}

    /** @return array<string, int|string> */
    public function claims(): array
    {
        return $this->claims;
    }

    public function verifies(string $expectedSignature): bool
    {
        return hash_equals($expectedSignature, $this->signature);
    }

    public function reservationId(): ?string
    {
        $reservationId = $this->claims['reservation_id'] ?? null;

        return is_string($reservationId) ? $reservationId : null;
    }

    public function __serialize(): array
    {
        throw new LogicException('AI execution capabilities cannot be serialized.');
    }

    public function __clone(): void
    {
        throw new LogicException('AI execution capabilities cannot be cloned.');
    }

    /** @return array{operation: string, attempt_number: int, expires_at: int} */
    public function __debugInfo(): array
    {
        return [
            'operation' => $this->claims['operation'],
            'attempt_number' => $this->claims['attempt_number'],
            'expires_at' => $this->claims['expires_at'],
        ];
    }
}
