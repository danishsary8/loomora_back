<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Log;
use LogicException;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use Throwable;

class WebPushSender
{
    private ?WebPush $client = null;

    public function __construct(private readonly ?ClientInterface $transport = null) {}

    public function configured(): bool
    {
        return filled(config('push.public_key')) && filled(config('push.private_key')) && filled(config('push.subject'));
    }

    /**
     * Names of the VAPID variables that are not set.
     *
     * @return list<string>
     */
    public function missingVariables(): array
    {
        return array_keys(array_filter([
            'VAPID_PUBLIC_KEY' => blank(config('push.public_key')),
            'VAPID_PRIVATE_KEY' => blank(config('push.private_key')),
            'VAPID_SUBJECT' => blank(config('push.subject')),
        ]));
    }

    public function available(): bool
    {
        if (! $this->configured()) {
            return false;
        }

        try {
            $factory = new HttpFactory;
            $this->client = new WebPush(
                ['VAPID' => [
                    'publicKey' => config('push.public_key'),
                    'privateKey' => config('push.private_key'),
                    'subject' => config('push.subject'),
                ]],
                ['TTL' => 600, 'urgency' => 'normal'],
                $this->transport ?? new Client(['timeout' => 2, 'allow_redirects' => false]),
                $factory,
                $factory,
            );
            $this->client->setReuseVAPIDHeaders(true);
        } catch (Throwable $error) {
            // The library's message names the problem (key length, subject format) and never contains a key.
            Log::warning('Web Push could not initialize its VAPID configuration.', [
                'reason' => $error->getMessage(),
                'public_key_length' => strlen((string) config('push.public_key')),
                'private_key_length' => strlen((string) config('push.private_key')),
                'subject_scheme' => strtok((string) config('push.subject'), ':'),
            ]);

            return false;
        }

        return true;
    }

    /** @param array{type: string, todo_id: string, title: string, body: string, url: string} $payload */
    public function send(PushSubscription $device, array $payload): ?int
    {
        $client = $this->client ?? throw new LogicException('Initialize the Web Push sender before sending.');

        try {
            $report = $client->sendOneNotification(Subscription::create([
                'endpoint' => $device->endpoint,
                'publicKey' => $device->public_key,
                'authToken' => $device->auth_token,
                'contentEncoding' => $device->content_encoding,
            ]), json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));

            return $report->getResponse()?->getStatusCode();
        } catch (Throwable) {
            // Provider exceptions may include a subscription URL or credentials.
            return null;
        }
    }
}
