<?php

namespace App\Contracts;

interface AssistantProvider
{
    /** @param list<array{role: string, content: string}> $messages
     * @return array<string, mixed>
     */
    public function reply(array $messages, string $systemInstruction): array;
}
