<?php

use App\Models\ScheduleItem;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

const ASSISTANT_GEMINI_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent';

/**
 * @param  list<array<string, mixed>>  $parts
 * @return array<string, mixed>
 */
function geminiAnswer(array $parts): array
{
    return [
        'candidates' => [['content' => ['role' => 'model', 'parts' => $parts]]],
        'usageMetadata' => ['promptTokenCount' => 900, 'candidatesTokenCount' => 40],
    ];
}

/**
 * @param  array<string, mixed>  $args
 * @return array<string, mixed>
 */
function geminiCall(string $name, array $args = []): array
{
    return ['functionCall' => ['name' => $name, 'args' => $args]];
}

/**
 * @return array<string, mixed>
 */
function assistantTurn(string $content = 'What is left today?'): array
{
    return ['messages' => [['role' => 'user', 'content' => $content]]];
}

/**
 * @param  list<array<string, mixed>>  $parts
 */
function suggestActions(mixed $test, array $parts): TestResponse
{
    Http::fake([ASSISTANT_GEMINI_URL => Http::response(geminiAnswer($parts))]);

    return $test->actingAs($test->user, 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn('Help me plan'))->assertOk();
}


beforeEach(function () {
    // 10:00 on Saturday 2026-10-24 in Phnom Penh (UTC+7).
    Carbon::setTestNow('2026-10-24 03:00:00');
    Sleep::fake();
    Http::preventStrayRequests();
    config(['assistant.api_key' => 'test-key', 'assistant.model' => 'gemini-3.5-flash-lite']);
    $this->user = User::factory()->create(['name' => 'Dara Sok', 'timezone' => 'Asia/Phnom_Penh']);
});

describe('access and input', function () {
    it('needs a signed-in user', function () {
        $this->postJson('/api/v1/assistant/messages', assistantTurn())->assertUnauthorized();
    });

    it('rejects bad conversations', function (array $body) {
        Http::fake();

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/assistant/messages', $body)
            ->assertUnprocessable();

        Http::assertNothingSent();
    })->with([
        'no messages' => [['messages' => []]],
        'unknown role' => [['messages' => [['role' => 'system', 'content' => 'Hi']]]],
        'empty content' => [['messages' => [['role' => 'user', 'content' => '']]]],
        'content too long' => [['messages' => [['role' => 'user', 'content' => str_repeat('a', 2001)]]]],
        'ends with the assistant' => [['messages' => [['role' => 'user', 'content' => 'Hi'], ['role' => 'assistant', 'content' => 'Hello']]]],
        'starts with the assistant' => [['messages' => [['role' => 'assistant', 'content' => 'Hello'], ['role' => 'user', 'content' => 'Hi']]]],
        'two user turns in a row' => [['messages' => [['role' => 'user', 'content' => 'Hi'], ['role' => 'user', 'content' => 'Again']]]],
        'too many turns' => [['messages' => array_map(fn (int $i) => ['role' => $i % 2 ? 'assistant' : 'user', 'content' => 'x'], range(0, 20))]],
    ]);

    it('answers 503 without an API key and calls nobody', function () {
        config(['assistant.api_key' => null]);
        Http::fake();

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/assistant/messages', assistantTurn())
            ->assertStatus(503)
            ->assertJsonPath('message', 'The assistant is not available right now.');

        Http::assertNothingSent();
    });
});

describe('the request to Gemini', function () {
    it('sends the instructions, help guide and only the user\'s own data', function () {
        Todo::factory()->for($this->user)->due('2026-10-24')->create(['title' => 'Finish report', 'notes' => 'private to-do notes']);
        Todo::factory()->due('2026-10-24')->create(['title' => 'Someone else\'s to-do']);
        ScheduleItem::factory()->for($this->user)->create(['title' => 'Math class', 'days' => [5]]);
        $this->user->notes()->create(['title' => 'Diary', 'body' => 'private note body']);
        Http::fake([ASSISTANT_GEMINI_URL => Http::response(geminiAnswer([['text' => 'You have one to-do left: Finish report.']]))]);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/assistant/messages', ['messages' => [
                ['role' => 'user', 'content' => 'Hi'],
                ['role' => 'assistant', 'content' => 'Hello!'],
                ['role' => 'user', 'content' => 'What is left today?'],
            ]])
            ->assertOk()
            ->assertExactJson(['data' => ['reply' => 'You have one to-do left: Finish report.', 'actions' => []]]);

        Http::assertSent(function (Request $request) {
            $system = $request['systemInstruction']['parts'][0]['text'];

            return $request->hasHeader('x-goog-api-key', 'test-key')
                && array_column($request['contents'], 'role') === ['user', 'model', 'user']
                && str_contains($system, 'You are Ask Loomora')
                && str_contains($system, 'Loomora help guide')
                && str_contains($system, 'Finish report')
                && str_contains($system, 'Math class')
                && str_contains($system, '"first_name":"Dara"')
                && str_contains($system, '"local_date":"2026-10-24"')
                && ! str_contains($system, $this->user->email)
                && ! str_contains($system, 'private to-do notes')
                && ! str_contains($system, 'private note body')
                && ! str_contains($system, 'Someone else')
                && array_column($request['tools'][0]['functionDeclarations'], 'name') === ['create_todo', 'add_subtasks', 'create_schedule_item', 'open_feedback']
                && $request['tools'][0]['functionDeclarations'][0]['parameters']['type'] === 'OBJECT'
                && ! isset($request['tools'][0]['functionDeclarations'][3]['parameters']);
        });
    });

    it('logs usage without any message text', function () {
        Log::spy();
        Http::fake([ASSISTANT_GEMINI_URL => Http::response(geminiAnswer([['text' => 'Secret answer']]))]);

        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn('My secret question'))->assertOk();

        Log::shouldHaveReceived('info')->with('assistant.reply', Mockery::on(
            fn (array $context) => array_keys($context) === ['model', 'latency_ms', 'prompt_tokens', 'output_tokens']
        ));
    });
});

describe('suggested actions', function () {
    it('returns a valid to-do and fills an empty reply', function () {
        suggestActions($this, [geminiCall('create_todo', [
            'title' => '  Gym  ', 'due_date' => '2026-10-25', 'category' => 'health',
            'repeat_rule' => ['type' => 'weekly', 'days' => [0.0, 2.0]], 'remind_at' => '2026-10-25T10:00:00Z',
        ])])
            ->assertJsonPath('data.reply', 'Here is a suggestion. Tap Add to save it.')
            ->assertJsonPath('data.actions', [[
                'type' => 'create_todo',
                'todo' => ['title' => 'Gym', 'category' => 'health', 'due_date' => '2026-10-25', 'repeat_rule' => ['type' => 'weekly', 'days' => [0, 2]]],
            ]]);

        expect(Todo::count())->toBe(0);
    });

    it('drops a to-do the store rules would reject', function () {
        suggestActions($this, [
            ['text' => 'Try this.'],
            geminiCall('create_todo', ['title' => 'Repeat without a date', 'repeat_rule' => ['type' => 'daily']]),
            geminiCall('create_todo', ['title' => str_repeat('a', 201)]),
            geminiCall('create_todo', ['title' => 'Bad category', 'category' => 'party']),
        ])->assertExactJson(['data' => ['reply' => 'Try this.', 'actions' => []]]);
    });

    it('keeps subtasks only for the user\'s own top-level to-do', function () {
        $own = Todo::factory()->for($this->user)->create();
        $subtask = Todo::factory()->subtaskOf($own)->create();
        $foreign = Todo::factory()->create();

        suggestActions($this, [
            geminiCall('add_subtasks', ['parent_id' => $own->id, 'titles' => ['Outline', ' ', 'Draft']]),
            geminiCall('add_subtasks', ['parent_id' => $foreign->id, 'titles' => ['Steal']]),
            geminiCall('add_subtasks', ['parent_id' => $subtask->id, 'titles' => ['Too deep']]),
            geminiCall('add_subtasks', ['titles' => ['No parent']]),
        ])->assertJsonPath('data.actions', [['type' => 'add_subtasks', 'parent_id' => $own->id, 'titles' => ['Outline', 'Draft']]]);
    });

    it('checks schedule items and returns whole weekdays', function () {
        suggestActions($this, [
            geminiCall('create_schedule_item', ['title' => 'Run', 'start_time' => '18:00', 'end_time' => '17:00', 'days' => [1]]),
            geminiCall('create_schedule_item', ['title' => 'Read', 'start_time' => '20:00', 'end_time' => '20:30', 'days' => [0.0, 6.0], 'category' => 'rest', 'ends_on' => '2027-01-01']),
        ])->assertJsonPath('data.actions', [[
            'type' => 'create_schedule_item',
            'item' => ['title' => 'Read', 'category' => 'rest', 'start_time' => '20:00', 'end_time' => '20:30', 'days' => [0, 6]],
        ]]);
    });

    it('offers feedback once, ignores unknown functions and returns at most three actions', function () {
        suggestActions($this, [
            geminiCall('open_feedback'),
            geminiCall('open_feedback'),
            geminiCall('delete_everything'),
            geminiCall('create_todo', ['title' => 'One']),
            geminiCall('create_todo', ['title' => 'Two']),
            geminiCall('create_todo', ['title' => 'Three']),
        ])->assertJsonPath('data.actions', [
            ['type' => 'open_feedback'],
            ['type' => 'create_todo', 'todo' => ['title' => 'One']],
            ['type' => 'create_todo', 'todo' => ['title' => 'Two']],
        ]);
    });

    it('says sorry when the answer is empty', function () {
        suggestActions($this, [])->assertExactJson(['data' => ['reply' => 'Sorry, I could not answer that. Please try asking another way.', 'actions' => []]]);
    });
});

describe('provider failures', function () {
    it('turns a quota error into 503 without retrying', function () {
        Http::fake([ASSISTANT_GEMINI_URL => Http::response(['error' => ['code' => 429]], 429)]);

        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertStatus(503);

        Http::assertSentCount(1);
    });

    it('retries a server error once, then answers 503', function () {
        Http::fake([ASSISTANT_GEMINI_URL => Http::response([], 500)]);

        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertStatus(503);

        Http::assertSentCount(2);
    });

    it('answers 503 when Gemini cannot be reached', function () {
        Http::fake([ASSISTANT_GEMINI_URL => Http::failedConnection()]);

        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertStatus(503);
    });
});

describe('rate limits', function () {
    beforeEach(fn () => Http::fake([ASSISTANT_GEMINI_URL => Http::response(geminiAnswer([['text' => 'Hi']]))]));

    it('allows 6 messages a minute per user', function () {
        $this->actingAs($this->user, 'sanctum');
        foreach (range(1, 6) as $_) {
            $this->postJson('/api/v1/assistant/messages', assistantTurn())->assertOk();
        }

        $this->postJson('/api/v1/assistant/messages', assistantTurn())->assertTooManyRequests();
        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertOk();
    });

    it('allows 30 messages a day per user', function () {
        $this->actingAs($this->user, 'sanctum');
        foreach (range(1, 30) as $i) {
            if ($i % 6 === 1) {
                $this->travel(61)->seconds();
            }
            $this->postJson('/api/v1/assistant/messages', assistantTurn())->assertOk();
        }

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/assistant/messages', assistantTurn())->assertTooManyRequests();
    });

    it('caps the whole app per day', function () {
        config(['assistant.limits.app_per_day' => 2]);

        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertOk();
        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertOk();
        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/assistant/messages', assistantTurn())->assertTooManyRequests();
    });
});
