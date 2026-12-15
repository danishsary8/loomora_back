<?php

use App\Models\DayLog;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-15 03:00:00');
    $this->user = User::factory()->create(['timezone' => 'Asia/Phnom_Penh']);
    $this->actingAs($this->user, 'sanctum');
});

function trackerPayload(): array
{
    $walk = (string) Str::uuid();
    $read = (string) Str::uuid();

    return [
        'day_logs' => [
            ['date' => '2026-12-14', 'water_glasses' => 6, 'mood' => 'good', 'energy' => 4],
            ['date' => '2026-12-15', 'water_glasses' => 2, 'mood' => null, 'energy' => null],
        ],
        'habits' => [
            ['id' => $walk, 'title' => 'Walk'],
            ['id' => $read, 'title' => 'Read'],
        ],
        'habit_checks' => [
            ['habit_id' => $walk, 'date' => '2026-12-14'],
            ['habit_id' => $read, 'date' => '2026-12-15'],
        ],
    ];
}

it('imports day logs, habits in order, and their checks', function () {
    $payload = trackerPayload();

    $this->postJson('/api/v1/import', $payload)->assertOk()
        ->assertJsonPath('data.day_logs', ['created' => 2, 'skipped' => 0])
        ->assertJsonPath('data.habits', ['created' => 2, 'skipped' => 0])
        ->assertJsonPath('data.habit_checks', ['created' => 2, 'skipped' => 0]);

    $this->getJson('/api/v1/days/2026-12-14/log')->assertOk()
        ->assertJsonPath('data', ['date' => '2026-12-14', 'water_glasses' => 6, 'mood' => 'good', 'energy' => 4]);
    $this->getJson('/api/v1/habits?date=2026-12-15')->assertOk()
        ->assertJsonPath('data.0.title', 'Walk')->assertJsonPath('data.0.done', false)
        ->assertJsonPath('data.1.title', 'Read')->assertJsonPath('data.1.done', true);
});

it('is safe to send again and never overwrites the account copy', function () {
    $payload = trackerPayload();
    $this->postJson('/api/v1/import', $payload)->assertOk();
    $this->putJson('/api/v1/days/2026-12-14/log', ['water_glasses' => 1, 'mood' => 'low', 'energy' => 2])->assertOk();

    $this->postJson('/api/v1/import', $payload)->assertOk()
        ->assertJsonPath('data.day_logs', ['created' => 0, 'skipped' => 2])
        ->assertJsonPath('data.habits', ['created' => 0, 'skipped' => 2])
        ->assertJsonPath('data.habit_checks', ['created' => 0, 'skipped' => 2]);

    expect(DayLog::where('local_date', '2026-12-14')->value('water_glasses'))->toBe(1)
        ->and(Habit::count())->toBe(2);
});

it('adds imported habits after the ones the account has', function () {
    $this->putJson('/api/v1/habits', ['items' => [['id' => (string) Str::uuid(), 'title' => 'Stretch']]])->assertOk();

    $this->postJson('/api/v1/import', trackerPayload())->assertOk();

    expect($this->user->habits()->orderBy('position')->pluck('title')->all())->toBe(['Stretch', 'Walk', 'Read']);
});

it('rejects bad tracker rows before writing anything', function (array $change, string $error) {
    $payload = array_replace_recursive(trackerPayload(), $change);

    $this->postJson('/api/v1/import', $payload)->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(DayLog::count())->toBe(0)->and(Habit::count())->toBe(0);
})->with([
    'too much water' => [['day_logs' => [0 => ['water_glasses' => 21]]], 'day_logs.0.water_glasses'],
    'unknown mood' => [['day_logs' => [0 => ['mood' => 'angry']]], 'day_logs.0.mood'],
    'energy out of range' => [['day_logs' => [0 => ['energy' => 6]]], 'day_logs.0.energy'],
    'same day twice' => [['day_logs' => [1 => ['date' => '2026-12-14']]], 'day_logs.1.date'],
    'blank habit' => [['habits' => [0 => ['title' => '   ']]], 'habits.0.title'],
    'check for an unknown habit' => [['habit_checks' => [0 => ['habit_id' => '7f1c2d3e-4a5b-4c6d-8e9f-0a1b2c3d4e5f']]], 'habit_checks.0.habit_id'],
]);

it('rejects the same habit ticked twice on one day', function () {
    $payload = trackerPayload();
    $payload['habit_checks'][1] = $payload['habit_checks'][0];

    $this->postJson('/api/v1/import', $payload)->assertUnprocessable()->assertJsonValidationErrors('habit_checks.1.date');
});

it('refuses a habit id that belongs to someone else', function () {
    $other = User::factory()->create();
    $taken = $other->habits()->create(['title' => 'Theirs', 'position' => 0]);
    $payload = trackerPayload();
    $payload['habits'][0]['id'] = $taken->id;
    $payload['habit_checks'][0]['habit_id'] = $taken->id;

    $this->postJson('/api/v1/import', $payload)->assertUnprocessable()
        ->assertJsonValidationErrors(['habits.0.id', 'habit_checks.0.habit_id']);

    expect($taken->checks()->count())->toBe(0)->and($taken->fresh()->title)->toBe('Theirs');
});

it('keeps the habit limit across the account and the import', function () {
    $this->putJson('/api/v1/habits', ['items' => collect(range(1, 9))
        ->map(fn (int $i) => ['id' => (string) Str::uuid(), 'title' => "Habit {$i}"])->all()])->assertOk();

    $this->postJson('/api/v1/import', trackerPayload())->assertUnprocessable()->assertJsonValidationErrors('habits');

    expect(Habit::count())->toBe(9);
});

it('leaves tracker counts out when none are sent', function () {
    $this->postJson('/api/v1/import', ['todos' => []])->assertOk()
        ->assertJsonMissingPath('data.day_logs')
        ->assertJsonMissingPath('data.habits')
        ->assertJsonMissingPath('data.habit_checks');
});
