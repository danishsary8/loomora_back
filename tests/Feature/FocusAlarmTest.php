<?php

use App\Models\FocusAlarm;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Push\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'push.public_key' => 'test-public-key',
        'push.private_key' => 'test-private-key',
        'push.subject' => 'mailto:push@example.com',
    ]);
    $this->user = User::factory()->create();
    $this->withToken($this->user->createToken('browser')->plainTextToken);
    $this->session = (string) Str::uuid();
});

function focusAlarm(string $session, int $revision, ?int $remainingMs, string $phase = 'focus'): array
{
    return ['session_id' => $session, 'revision' => $revision, 'remaining_ms' => $remainingMs, 'phase' => $phase];
}

/** Records every payload the scheduler sends. */
function recordFocusPushes(): ArrayObject
{
    $sent = new ArrayObject;
    $sender = Mockery::mock(WebPushSender::class);
    app()->instance(WebPushSender::class, $sender);
    $sender->shouldReceive('available')->andReturnTrue();
    $sender->shouldReceive('send')->andReturnUsing(function (PushSubscription $device, array $payload) use ($sent): int {
        $sent[] = $payload;

        return 201;
    });

    return $sent;
}

function subscribeFocusDevice(object $test): void
{
    $test->postJson('/api/v1/push/subscriptions', [
        'endpoint' => 'https://fcm.googleapis.com/fcm/send/focus-device',
        'keys' => ['p256dh' => 'B'.str_repeat('A', 86), 'auth' => str_repeat('A', 22)],
        'content_encoding' => 'aes128gcm',
    ])->assertNoContent();
}

it('requires a bearer token', function () {
    $this->app['auth']->forgetGuards();
    $this->withoutToken()->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertUnauthorized();
});

it('validates the alarm', function (array $body, string $field) {
    $this->putJson('/api/v1/focus-alarm', $body)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'session id' => [['session_id' => 'nope', 'revision' => 0, 'remaining_ms' => 1000, 'phase' => 'focus'], 'session_id'],
    'negative revision' => [['session_id' => '0b8a8f9e-7c4f-4a43-9a43-4c1f2a0a9b11', 'revision' => -1, 'remaining_ms' => 1000, 'phase' => 'focus'], 'revision'],
    'no time left' => [['session_id' => '0b8a8f9e-7c4f-4a43-9a43-4c1f2a0a9b11', 'revision' => 0, 'remaining_ms' => 0, 'phase' => 'focus'], 'remaining_ms'],
    'longer than a countdown' => [['session_id' => '0b8a8f9e-7c4f-4a43-9a43-4c1f2a0a9b11', 'revision' => 0, 'remaining_ms' => 240 * 60_000 + 1, 'phase' => 'focus'], 'remaining_ms'],
    'unknown phase' => [['session_id' => '0b8a8f9e-7c4f-4a43-9a43-4c1f2a0a9b11', 'revision' => 0, 'remaining_ms' => 1000, 'phase' => 'nap'], 'phase'],
    'time without a phase' => [['session_id' => '0b8a8f9e-7c4f-4a43-9a43-4c1f2a0a9b11', 'revision' => 0, 'remaining_ms' => 1000], 'phase'],
]);

it('pushes once when the focus time is up', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 25 * 60_000))->assertNoContent();

    $this->travel(24)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(0);

    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');
    Artisan::call('reminders:push-due');
    expect($sent->getArrayCopy())->toBe([[
        'type' => 'focus_end',
        'phase' => 'focus',
        'title' => 'Focus time is up',
        'body' => 'Take a break, then start the next round.',
        'url' => '/focus',
    ]]);
});

it('says the break is over when a break ends', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 3, 5 * 60_000, 'short_break'))->assertNoContent();

    $this->travel(6)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent[0]['phase'])->toBe('short_break')->and($sent[0]['title'])->toBe('Break is over');
});

it('does not push a paused or finished timer', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 1, null))->assertNoContent();

    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(0);
});

it('ignores a late update from an older revision', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 2, null))->assertNoContent();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 1, 60_000))->assertNoContent();

    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(0);
});

it('keeps a new session when the old one clears late', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();
    $this->putJson('/api/v1/focus-alarm', focusAlarm((string) Str::uuid(), 5, null))->assertNoContent();

    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(1);
});

it('pushes again after a resume moves the end time', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();
    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');

    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 2, 5 * 60_000, 'short_break'))->assertNoContent();
    $this->travel(6)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(2);
});

it('does not repeat a delivered alarm when the same revision is sent again', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();
    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');

    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();
    $this->travel(2)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(1);
});

it('drops an alarm that ended more than ten minutes before the scheduler ran', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();

    $this->travel(12)->minutes();
    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(0);
});

it('only sends to the alarm owner', function () {
    subscribeFocusDevice($this);
    $sent = recordFocusPushes();
    $other = User::factory()->create();
    FocusAlarm::create([
        'user_id' => $other->id,
        'session_id' => (string) Str::uuid(),
        'revision' => 0,
        'phase' => 'focus',
        'ends_at' => now()->subMinute(),
    ]);

    Artisan::call('reminders:push-due');
    expect($sent)->toHaveCount(0);
});

it('removes the alarm with the account', function () {
    $this->putJson('/api/v1/focus-alarm', focusAlarm($this->session, 0, 60_000))->assertNoContent();
    $this->user->delete();
    $this->assertDatabaseCount('focus_alarms', 0);
});
