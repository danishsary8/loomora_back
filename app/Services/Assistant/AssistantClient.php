<?php

namespace App\Services\Assistant;

/** One AI provider. Gemini today; another provider is one more implementation. */
interface AssistantClient
{
    /**
     * @param  list<array{role: string, content: string}>  $messages  oldest first, roles `user` and `assistant`
     * @param  list<array{name: string, description: string, parameters: array<string, mixed>}>  $functions  JSON Schema parameters
     *
     * @throws AssistantUnavailable
     */
    public function reply(string $instructions, array $messages, array $functions): ModelReply;
}
