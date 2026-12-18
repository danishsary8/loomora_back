<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['timezone' => 'Asia/Phnom_Penh']);
    $this->token = $this->user->createToken('browser');
    $this->withToken($this->token->plainTextToken);
});

/** One row of every kind, in the shapes `POST /import` takes. */
function exportPlan(): array
{
    $todo = (string) Str::uuid();
    $item = (string) Str::uuid();
    $habit = (string) Str::uuid();

    return [
        'todos' => [
            ['id' => $todo, 'title' => 'Read chapter 3', 'category' => 'study', 'due_date' => '2026-12-18', 'priority' => 'high',
                'notes' => 'Pages 40-60', 'parent_id' => null, 'repeat_rule' => null, 'next_todo_id' => null,
                'remind_at' => '2026-12-18T01:00:00Z', 'remind_dismissed_at' => null, 'done_at' => null, 'created_at' => '2026-12-17T01:00:00Z'],
            ['id' => (string) Str::uuid(), 'title' => 'Take notes', 'category' => 'study', 'due_date' => null, 'priority' => 'normal',
                'notes' => null, 'parent_id' => $todo, 'repeat_rule' => null, 'next_todo_id' => null,
                'remind_at' => null, 'remind_dismissed_at' => null, 'done_at' => '2026-12-18T02:00:00Z', 'created_at' => '2026-12-17T01:05:00Z'],
        ],
        'schedule_items' => [
            ['id' => $item, 'title' => 'Lecture', 'category' => 'study', 'start_time' => '09:00', 'end_time' => '10:30',
                'days' => [1, 3], 'starts_on' => '2026-12-14', 'ends_on' => null, 'created_at' => '2026-12-14T00:00:00Z'],
        ],
        'exceptions' => [
            ['id' => (string) Str::uuid(), 'schedule_item_id' => $item, 'date' => '2026-12-16', 'type' => 'override',
                'title' => 'Lecture (room 2)', 'start_time' => '10:00', 'end_time' => '11:30'],
        ],
        'checkins' => [
            ['id' => (string) Str::uuid(), 'schedule_item_id' => $item, 'date' => '2026-12-14', 'done_at' => '2026-12-14T03:30:00Z'],
        ],
        'focus_sessions' => [[
            'id' => (string) Str::uuid(),
            'mode' => 'stopwatch',
            'end_reason' => 'completed',
            'started_at' => '2026-12-17T02:00:00.000Z',
            'ended_at' => '2026-12-17T02:01:30.000Z',
            'todo_id' => $todo,
            'segments' => [
                ['type' => 'focus', 'started_at' => '2026-12-17T02:00:00.000Z', 'ended_at' => '2026-12-17T02:01:30.000Z', 'active_ms' => 90000],
            ],
        ]],
        'notes' => [
            ['id' => (string) Str::uuid(), 'title' => 'Ideas', 'body' => 'Write the essay outline', 'schedule_item_id' => null,
                'local_date' => null, 'pinned' => true, 'color' => 'work', 'tags' => ['essay'],
                'created_at' => '2026-12-15T00:00:00Z', 'updated_at' => '2026-12-16T00:00:00Z'],
        ],
        'daily_intentions' => [
            ['date' => '2026-12-17', 'text' => 'Finish the essay'],
            ['date' => '2026-12-17', 'text' => 'Walk 20 minutes'],
        ],
        'day_logs' => [['date' => '2026-12-17', 'water_glasses' => 6, 'mood' => 'good', 'energy' => 4]],
        'habits' => [['id' => $habit, 'title' => 'Stretch']],
        'habit_checks' => [['habit_id' => $habit, 'date' => '2026-12-17']],
    ];
}

function importForExport(array $plan): void
{
    test()->postJson('/api/v1/import', $plan)->assertOk();
}

/** The test client keeps the first signed-in user unless the guards are reset. */
function signInForExport(string $token): void
{
    Auth::forgetGuards();
    test()->withToken($token);
}

it('needs a signed-in account', function () {
    $this->withToken('')->flushHeaders();

    $this->getJson('/api/v1/me/export')->assertUnauthorized();
});

it('gives back every imported row in the import shape, with the account and a format version', function () {
    $plan = exportPlan();
    importForExport($plan);

    $response = $this->getJson('/api/v1/me/export')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $data = $response->json('data');

    expect($data)->toMatchArray(['app' => 'Loomora', 'format_version' => 1])
        ->and($data['account'])->toMatchArray(['id' => $this->user->id, 'email' => $this->user->email])
        ->and($data['exported_at'])->toBeString();
    foreach (['todos', 'schedule_items', 'exceptions', 'checkins', 'notes', 'daily_intentions', 'day_logs', 'habits', 'habit_checks'] as $list) {
        expect($data[$list])->toBe($plan[$list], "the {$list} list");
    }
    expect($data['focus_sessions'])->toHaveCount(1)
        ->and($data['focus_sessions'][0])->toMatchArray([
            'id' => $plan['focus_sessions'][0]['id'],
            'todo_id' => $plan['todos'][0]['id'],
            'focus_ms' => 90000,
        ])
        ->and($data['focus_sessions'][0])->not->toHaveKey('created_at')
        ->and($data['feedback'])->toBe([]);
});

it('includes feedback the account sent', function () {
    $this->postJson('/api/v1/feedback', ['message' => 'Please add a dark mode'])->assertCreated();

    expect($this->getJson('/api/v1/me/export')->json('data.feedback'))
        ->toHaveCount(1)
        ->and($this->getJson('/api/v1/me/export')->json('data.feedback.0.message'))->toBe('Please add a dark mode');
});

it('leaves out deleted rows and everything that belongs to another account', function () {
    $plan = exportPlan();
    importForExport($plan);
    $this->deleteJson('/api/v1/todos/'.$plan['todos'][0]['id'])->assertSuccessful();
    $this->deleteJson('/api/v1/notes/'.$plan['notes'][0]['id'])->assertSuccessful();
    $this->deleteJson('/api/v1/focus-sessions/'.$plan['focus_sessions'][0]['id'])->assertSuccessful();

    $other = User::factory()->create();
    signInForExport($other->createToken('browser')->plainTextToken);
    importForExport(exportPlan());
    $this->postJson('/api/v1/feedback', ['message' => 'Not yours'])->assertCreated();
    signInForExport($this->token->plainTextToken);

    $data = $this->getJson('/api/v1/me/export')->assertOk()->json('data');

    expect($data['todos'])->toBe([])
        ->and($data['notes'])->toBe([])
        ->and($data['focus_sessions'])->toBe([])
        ->and($data['feedback'])->toBe([])
        ->and(array_column($data['schedule_items'], 'id'))->toBe([$plan['schedule_items'][0]['id']])
        ->and(array_column($data['habits'], 'id'))->toBe([$plan['habits'][0]['id']])
        ->and($data['habit_checks'])->toBe($plan['habit_checks']);
});

it('never includes the password, sign-in tokens or push keys', function () {
    $this->user->forceFill(['password' => 'correct horse battery'])->save();
    $this->user->pushSubscriptions()->create([
        'endpoint' => 'https://push.example.com/secret-endpoint',
        'personal_access_token_id' => $this->token->accessToken->id,
        'public_key' => 'secret-public-key',
        'auth_token' => 'secret-auth-token',
        'content_encoding' => 'aes128gcm',
    ]);

    $body = $this->getJson('/api/v1/me/export')->assertOk()->getContent();

    expect($body)->not->toContain($this->user->fresh()->password)
        ->not->toContain($this->token->plainTextToken)
        ->not->toContain(explode('|', $this->token->plainTextToken)[1])
        ->not->toContain('secret-endpoint')
        ->not->toContain('secret-public-key')
        ->not->toContain('secret-auth-token');
});

it('allows five downloads an hour per account', function () {
    foreach (range(1, 5) as $_) {
        $this->getJson('/api/v1/me/export')->assertOk();
    }

    $this->getJson('/api/v1/me/export')->assertTooManyRequests();
});
