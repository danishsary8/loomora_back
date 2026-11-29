<?php

namespace App\Services\Assistant;

/** What the model answered: its text and the functions it asked to call, not yet checked. */
final readonly class ModelReply
{
    /**
     * @param  list<array{name: string, args: array<string, mixed>}>  $calls
     */
    public function __construct(public string $text, public array $calls) {}
}
