<?php

use App\Models\PushSubscription;
use App\Models\Todo;
use App\Models\User;
use App\Services\Push\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Minishlink\WebPush\VAPID;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'push.public_key' => 'test-public-key',
        'push.private_key' => 'test-private-key',
        'push.subject' => 'mailto:push@example.com',
        'push.scheduler_token' => str_repeat('s', 64),
    ]);
    $this->user = User::factory()->create();
    $this->bearer = $this->user->createToken('first-browser')->plainTextToken;
});

function browserPushSubscription(string $device = 'first'): array
{
    return [
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$device,
        'keys' => ['p256dh' => 'B'.str_repeat('A', 86), 'auth' => str_repeat('A', 22)],
        'content_encoding' => 'aes128gcm',
    ];
}

it('requires a bearer and exposes only the VAPID public key', function () {
    $vapid = VAPID::createVapidKeys();
    config(['push.public_key' => $vapid['publicKey'], 'push.private_key' => $vapid['privateKey']]);
    $this->getJson('/api/v1/push/public-key')->assertUnauthorized();
    $this->withToken($this->bearer)->getJson('/api/v1/push/public-key')
        ->assertOk()->assertExactJson(['data' => ['key' => $vapid['publicKey']]]);

    config(['push.private_key' => null]);
    $this->getJson('/api/v1/push/public-key')->assertServiceUnavailable();
});

it('upserts a device for its owner and scopes removal to the account', function () {
    $subscription = browserPushSubscription();
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', $subscription)->assertNoContent();
    $subscription['keys']['auth'] = str_repeat('B', 22);
    $this->postJson('/api/v1/push/subscriptions', $subscription)->assertNoContent();
    $this->assertDatabaseCount('push_subscriptions', 1);
    expect(PushSubscription::firstOrFail()->auth_token)->toBe($subscription['keys']['auth']);

    $otherBearer = User::factory()->create()->createToken('another-browser')->plainTextToken;
    $this->app['auth']->forgetGuards();
    $this->withToken($otherBearer)->postJson('/api/v1/push/subscriptions', $subscription)->assertConflict();
    $this->deleteJson('/api/v1/push/subscriptions', ['endpoint' => $subscription['endpoint']])->assertNoContent();
    $this->assertDatabaseCount('push_subscriptions', 1);

    $this->app['auth']->forgetGuards();
    $this->withToken($this->bearer)
        ->deleteJson('/api/v1/push/subscriptions', ['endpoint' => $subscription['endpoint']])->assertNoContent();
    $this->assertDatabaseCount('push_subscriptions', 0);
});

it('limits registrations to browser push services', function (string $endpoint) {
    $subscription = browserPushSubscription();
    $subscription['endpoint'] = $endpoint;
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', $subscription)
        ->assertUnprocessable()->assertJsonValidationErrors('endpoint');
})->with([
    'https://invalid.example/push',
    'http://fcm.googleapis.com/fcm/send/device',
    'https://fcm.googleapis.com:444/fcm/send/device',
    'https://fcm.googleapis.com@invalid.example/push',
]);

it('deletes subscriptions with revoked tokens and deleted accounts', function () {
    $otherBearer = $this->user->createToken('other-browser')->plainTextToken;
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    $this->app['auth']->forgetGuards();
    $this->withToken($otherBearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription('other'))->assertNoContent();

    $this->app['auth']->forgetGuards();
    $this->withToken($this->bearer)->postJson('/api/v1/auth/logout')->assertNoContent();
    expect(PushSubscription::sole()->endpoint)->toBe(browserPushSubscription('other')['endpoint']);

    $this->user->tokens()->delete();
    $this->assertDatabaseCount('push_subscriptions', 0);

    $newBearer = $this->user->createToken('new-browser')->plainTextToken;
    $this->app['auth']->forgetGuards();
    $this->withToken($newBearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    $this->user->delete();
    $this->assertDatabaseCount('push_subscriptions', 0);
});

it('claims due reminders once, removes gone devices, and sends again after a snooze', function () {
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    $this->postJson('/api/v1/push/subscriptions', browserPushSubscription('gone'))->assertNoContent();
    $this->postJson('/api/v1/push/subscriptions', browserPushSubscription('missing'))->assertNoContent();

    $due = Todo::factory()->for($this->user)->create([
        'title' => 'Call mum',
        'notes' => 'Private notes',
        'remind_at' => now()->subMinute(),
    ]);
    Todo::factory()->for($this->user)->create(['remind_at' => now()->addHour()]);
    Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute(), 'done_at' => now()]);
    Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute(), 'remind_dismissed_at' => now()]);
    Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute()])->delete();
    Todo::factory()->create(['remind_at' => now()->subMinute()]);

    $sent = [];
    $sender = $this->mock(WebPushSender::class);
    $sender->shouldReceive('available')->times(3)->andReturnTrue();
    $sender->shouldReceive('send')->times(4)
        ->andReturnUsing(function (PushSubscription $subscription, array $payload) use (&$sent): int {
            $sent[] = $payload;

            return match ($subscription->endpoint) {
                browserPushSubscription('gone')['endpoint'] => 410,
                browserPushSubscription('missing')['endpoint'] => 404,
                default => 201,
            };
        });

    expect(Artisan::call('reminders:push-due'))->toBe(0)
        ->and(Artisan::call('reminders:push-due'))->toBe(0)
        ->and($sent)->toHaveCount(3)
        ->and($sent[0])->toBe(['type' => 'reminder', 'todo_id' => $due->id, 'title' => 'Call mum', 'body' => 'To-do reminder', 'url' => '/today'])
        ->and($due->refresh()->reminder_pushed_at)->not->toBeNull()
        ->and(PushSubscription::sole()->last_used_at)->not->toBeNull();

    $this->getJson('/api/v1/reminders/due')->assertOk()->assertJsonPath('data.0.id', $due->id);
    $this->postJson("/api/v1/todos/{$due->id}/reminder/snooze", ['minutes' => 10])->assertOk();
    expect($due->refresh()->reminder_pushed_at)->toBeNull();
    $this->travel(11)->minutes();
    expect(Artisan::call('reminders:push-due'))->toBe(0)->and($sent)->toHaveCount(4);
});

it('pushes only reminders that came due within the last hour and keeps older ones in-app', function () {
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    $recent = Todo::factory()->for($this->user)->create(['title' => 'Recent', 'remind_at' => now()->subMinutes(59)]);
    $stale = Todo::factory()->for($this->user)->create(['title' => 'Stale', 'remind_at' => now()->subMinutes(61)]);

    $sent = [];
    $sender = $this->mock(WebPushSender::class);
    $sender->shouldReceive('available')->andReturnTrue();
    $sender->shouldReceive('send')->andReturnUsing(function (PushSubscription $subscription, array $payload) use (&$sent): int {
        $sent[] = $payload['title'];

        return 201;
    });

    expect(Artisan::call('reminders:push-due'))->toBe(0)
        ->and($sent)->toBe(['Recent'])
        ->and($stale->refresh()->reminder_pushed_at)->toBeNull();

    $this->getJson('/api/v1/reminders/due')->assertOk()
        ->assertJsonPath('data.*.id', [$stale->id, $recent->id]);
});

it('only runs the scheduler with the configured header', function () {
    $this->mock(WebPushSender::class)->shouldReceive('available')->once()->andReturnTrue();
    $url = '/api/v1/internal/run-scheduler';
    $token = config('push.scheduler_token');

    $this->postJson($url)->assertUnauthorized();
    $this->postJson($url, ['token' => $token], ['X-Scheduler-Token' => 'wrong'])->assertUnauthorized();
    $this->postJson($url, [], ['X-Scheduler-Token' => $token])->assertNoContent();

    config(['push.scheduler_token' => null]);
    $this->postJson($url, [], ['X-Scheduler-Token' => $token])->assertUnauthorized();
});

it('clears a claim made after the to-do was loaded for snoozing', function () {
    $todo = Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute()]);
    $loadedForSnooze = Todo::findOrFail($todo->id);
    Todo::whereKey($todo->id)->toBase()->update(['reminder_pushed_at' => now()]);

    $loadedForSnooze->snoozeReminder(10);

    expect($todo->refresh()->reminder_pushed_at)->toBeNull();
});

it('skips a device signed out during an in-progress reminder', function () {
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    $second = $this->user->createToken('second-browser');
    $this->app['auth']->forgetGuards();
    $this->withToken($second->plainTextToken)
        ->postJson('/api/v1/push/subscriptions', browserPushSubscription('second'))->assertNoContent();
    Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute()]);

    $sender = $this->mock(WebPushSender::class);
    $sender->shouldReceive('available')->once()->andReturnTrue();
    $sender->shouldReceive('send')->once()
        ->andReturnUsing(function (PushSubscription $device) use ($second): int {
            expect($device->endpoint)->toBe(browserPushSubscription()['endpoint']);
            $second->accessToken->delete();

            return 201;
        });

    expect(Artisan::call('reminders:push-due'))->toBe(0);
});

it('keeps a refreshed registration if the old credentials return gone', function () {
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute()]);
    $refreshedKey = str_repeat('B', 22);

    $sender = $this->mock(WebPushSender::class);
    $sender->shouldReceive('available')->once()->andReturnTrue();
    $sender->shouldReceive('send')->once()
        ->andReturnUsing(function (PushSubscription $device) use ($refreshedKey): int {
            PushSubscription::whereKey($device->id)->update(['auth_token' => $refreshedKey]);

            return 410;
        });

    expect(Artisan::call('reminders:push-due'))->toBe(0)
        ->and(PushSubscription::sole()->auth_token)->toBe($refreshedKey);
});

it('stops sending the occurrence when the reminder is snoozed mid-delivery', function () {
    $this->withToken($this->bearer)->postJson('/api/v1/push/subscriptions', browserPushSubscription())->assertNoContent();
    $this->postJson('/api/v1/push/subscriptions', browserPushSubscription('second'))->assertNoContent();
    $todo = Todo::factory()->for($this->user)->create(['remind_at' => now()->subMinute()]);

    $sender = $this->mock(WebPushSender::class);
    $sender->shouldReceive('available')->once()->andReturnTrue();
    $sender->shouldReceive('send')->once()->andReturnUsing(function () use ($todo): int {
        $todo->snoozeReminder(10);

        return 201;
    });

    expect(Artisan::call('reminders:push-due'))->toBe(0)
        ->and($todo->refresh()->reminder_pushed_at)->toBeNull();
});

it('rate limits scheduler calls', function () {
    for ($call = 0; $call < 6; $call++) {
        $this->postJson('/api/v1/internal/run-scheduler')->assertUnauthorized();
    }

    $this->postJson('/api/v1/internal/run-scheduler')->assertTooManyRequests();
});
