<?php

namespace App\Services\Assistant;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Google Gemini API (`generateContent`). Logs never hold message text. */
class GeminiClient implements AssistantClient
{
    public function __construct(private readonly ?string $apiKey, private readonly string $model) {}

    public function reply(string $instructions, array $messages, array $functions): ModelReply
    {
        if ($this->apiKey === null || $this->apiKey === '') {
            throw new AssistantUnavailable('No assistant API key is configured.');
        }

        $started = hrtime(true);
        $response = $this->send($this->body($instructions, $messages, $functions));
        $usage = $response->json('usageMetadata', []);

        Log::info('assistant.reply', [
            'model' => $this->model,
            'latency_ms' => intdiv(hrtime(true) - $started, 1_000_000),
            'prompt_tokens' => $usage['promptTokenCount'] ?? null,
            'output_tokens' => $usage['candidatesTokenCount'] ?? null,
        ]);

        return self::parse($response->json('candidates.0.content.parts', []));
    }

    /**
     * One retry on a provider 5xx. A 429 (quota) or 4xx is not retried.
     *
     * @param  array<string, mixed>  $body
     */
    private function send(array $body): Response
    {
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->timeout(config('assistant.timeout_seconds'))
                ->retry(2, 500, fn (Throwable $e) => $e instanceof RequestException && $e->response->serverError(), throw: false)
                ->post(config('assistant.endpoint')."/{$this->model}:generateContent", $body);
        } catch (ConnectionException $e) {
            Log::warning('assistant.provider_unreachable', ['model' => $this->model]);

            throw new AssistantUnavailable('The AI provider could not be reached.', previous: $e);
        }

        if ($response->failed()) {
            Log::warning('assistant.provider_failed', ['model' => $this->model, 'status' => $response->status()]);

            throw new AssistantUnavailable("The AI provider answered {$response->status()}.");
        }

        return $response;
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array{name: string, description: string, parameters: array<string, mixed>}>  $functions
     * @return array<string, mixed>
     */
    private function body(string $instructions, array $messages, array $functions): array
    {
        return [
            'systemInstruction' => ['parts' => [['text' => $instructions]]],
            'contents' => array_map(fn (array $message) => [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ], $messages),
            'tools' => [['functionDeclarations' => array_map(self::declaration(...), $functions)]],
            'generationConfig' => [
                'maxOutputTokens' => config('assistant.max_output_tokens'),
                'temperature' => 0.3,
            ],
        ];
    }

    /**
     * @param  array{name: string, description: string, parameters: array<string, mixed>}  $function
     * @return array<string, mixed>
     */
    private static function declaration(array $function): array
    {
        $declaration = ['name' => $function['name'], 'description' => $function['description']];

        // Gemini rejects an object schema with no properties, so a function without arguments sends none.
        if (($function['parameters']['properties'] ?? []) !== []) {
            $declaration['parameters'] = self::schema($function['parameters']);
        }

        return $declaration;
    }

    /**
     * Gemini's schema names types in capitals (`OBJECT`, `STRING`, ...).
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private static function schema(array $schema): array
    {
        foreach ($schema as $key => $value) {
            $schema[$key] = match (true) {
                $key === 'type' && is_string($value) => strtoupper($value),
                $key === 'properties' && is_array($value) => array_map(self::schema(...), $value),
                $key === 'items' && is_array($value) => self::schema($value),
                default => $value,
            };
        }

        return $schema;
    }

    /**
     * A blocked or empty answer has no parts and becomes an empty reply.
     *
     * @param  array<int, mixed>  $parts
     */
    private static function parse(array $parts): ModelReply
    {
        $text = [];
        $calls = [];

        foreach ($parts as $part) {
            if (($part['thought'] ?? false) === true) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $text[] = $part['text'];
            } elseif (isset($part['functionCall']['name']) && is_string($part['functionCall']['name'])) {
                $args = $part['functionCall']['args'] ?? [];
                $calls[] = ['name' => $part['functionCall']['name'], 'args' => is_array($args) ? $args : []];
            }
        }

        return new ModelReply(trim(implode('', $text)), $calls);
    }
}
