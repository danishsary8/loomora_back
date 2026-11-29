<?php

use App\Models\PushSubscription;
use App\Services\Push\WebPushSender;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\VAPID;

it('builds a VAPID-authenticated request with an encrypted payload', function () {
    $vapid = VAPID::createVapidKeys();
    config([
        'push.public_key' => $vapid['publicKey'],
        'push.private_key' => $vapid['privateKey'],
        'push.subject' => 'mailto:push@example.com',
    ]);

    $requests = [];
    $handler = HandlerStack::create(new MockHandler([new Response(201)]));
    $handler->push(Middleware::history($requests));
    $sender = new WebPushSender(new Client(['handler' => $handler]));
    $device = new PushSubscription([
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/example',
        'public_key' => VAPID::createVapidKeys()['publicKey'],
        'auth_token' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
        'content_encoding' => 'aes128gcm',
    ]);

    expect($sender->available())->toBeTrue()
        ->and($sender->send($device, [
            'type' => 'reminder',
            'todo_id' => 'todo-id',
            'title' => 'Private title',
            'body' => 'To-do reminder',
            'url' => '/today',
        ]))->toBe(201);

    $request = $requests[0]['request'];
    expect((string) $request->getUri())->toBe($device->endpoint)
        ->and($request->getMethod())->toBe('POST')
        ->and($request->getHeaderLine('Authorization'))->toStartWith('vapid ')
        ->and($request->getHeaderLine('Content-Encoding'))->toBe('aes128gcm')
        ->and((string) $request->getBody())->not->toContain('Private title');
});
