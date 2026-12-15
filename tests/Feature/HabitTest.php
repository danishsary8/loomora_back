<?php

use App\Models\Habit;
use App\Models\HabitCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    // 10:00 on 2026-10-24 in Phnom Penh (UTC+7).
    Carbon::setTestNow('2026-10-24 03:00:00');
    $this->user = User::factory()->create(['timezone' => 'Asia/Phnom_Penh']);
    $this->actingAs($this->user, 'sanctum');
    $this->ids = [(string) Str::uuid(), (string) Str::uuid(), (string) Str::uuid()];
});

function saveHabits(array $titles, array $ids): void
{
    $items = array_map(fn ($title, $id) => ['id' => $id, 'title' => $title], $titles, array_slice($ids, 0, count($titles)));
    test()->putJson('/api/v1/habits', ['items' => $items])->assertOk();
}

it('starts with no habits', function () {
    $this->getJson('/api/v1/habits?date=2026-10-24')->assertOk()->assertExactJson(['data' => []]);
});

it('saves the list in order and shows each habit undone', function () {
    $this->putJson('/api/v1/habits', ['items' => [
        ['id' => $this->ids[0], 'title' => '  Up at 6:00 '],
        ['id' => $this->ids[1], 'title' => 'Phone away by 9 pm'],
    ]])->assertOk()->assertExactJson(['data' => [
        ['id' => $this->ids[0], 'title' => 'Up at 6:00', 'done' => false],
        ['id' => $this->ids[1], 'title' => 'Phone away by 9 pm', 'done' => false],
    ]]);

    $this->getJson('/api/v1/habits?date=2026-10-24')->assertJsonPath('data.1.title', 'Phone away by 9 pm');
});

it('ticks a habit for one day only, and unticks it', function () {
    saveHabits(['Read', 'Walk'], $this->ids);

    $this->putJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNoContent();
    $this->putJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNoContent();

    $this->getJson('/api/v1/habits?date=2026-10-24')
        ->assertJsonPath('data.0.done', true)
        ->assertJsonPath('data.1.done', false);
    $this->getJson('/api/v1/habits?date=2026-10-23')->assertJsonPath('data.0.done', false);
    expect(HabitCheck::count())->toBe(1);

    $this->deleteJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNoContent();
    $this->deleteJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNoContent();
    $this->getJson('/api/v1/habits?date=2026-10-24')->assertJsonPath('data.0.done', false);
});

it('renames and reorders without losing ticks, and drops left-out habits with theirs', function () {
    saveHabits(['Read', 'Walk', 'Stretch'], $this->ids);
    $this->putJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNoContent();
    $this->putJson("/api/v1/habits/{$this->ids[2]}/checks/2026-10-24")->assertNoContent();

    $this->putJson('/api/v1/habits', ['items' => [
        ['id' => $this->ids[1], 'title' => 'Walk 20 min'],
        ['id' => $this->ids[0], 'title' => 'Read a book'],
    ]])->assertOk()->assertExactJson(['data' => [
        ['id' => $this->ids[1], 'title' => 'Walk 20 min', 'done' => false],
        ['id' => $this->ids[0], 'title' => 'Read a book', 'done' => true],
    ]]);

    expect(Habit::count())->toBe(2)->and(HabitCheck::count())->toBe(1);
});

it('validates the list', function (array $items, string $field) {
    $this->putJson('/api/v1/habits', ['items' => $items])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'blank title' => [[['id' => '0b6a2c1e-6d2b-4a51-9a8e-3f1b2c4d5e6f', 'title' => '  ']], 'items.0.title'],
    'long title' => [[['id' => '0b6a2c1e-6d2b-4a51-9a8e-3f1b2c4d5e6f', 'title' => str_repeat('a', 121)]], 'items.0.title'],
    'bad id' => [[['id' => 'nope', 'title' => 'Read']], 'items.0.id'],
    'repeated id' => [[
        ['id' => '0b6a2c1e-6d2b-4a51-9a8e-3f1b2c4d5e6f', 'title' => 'Read'],
        ['id' => '0b6a2c1e-6d2b-4a51-9a8e-3f1b2c4d5e6f', 'title' => 'Walk'],
    ], 'items.1.id'],
    'too many' => [array_map(fn ($i) => ['id' => sprintf('0b6a2c1e-6d2b-4a51-9a8e-%012d', $i), 'title' => "H{$i}"], range(1, 11)), 'items'],
]);

it('needs items and a date in range', function () {
    $this->putJson('/api/v1/habits', [])->assertUnprocessable()->assertJsonValidationErrors('items');
    $this->getJson('/api/v1/habits')->assertUnprocessable()->assertJsonValidationErrors('date');
    $this->getJson('/api/v1/habits?date=2028-01-01')->assertUnprocessable()->assertJsonValidationErrors('date');

    saveHabits(['Read'], $this->ids);
    $this->putJson("/api/v1/habits/{$this->ids[0]}/checks/2028-01-01")->assertUnprocessable()->assertJsonValidationErrors('date');
});

it('keeps habits private to each user', function () {
    saveHabits(['Read'], $this->ids);

    $other = User::factory()->create(['timezone' => 'Asia/Phnom_Penh']);
    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/v1/habits?date=2026-10-24')->assertExactJson(['data' => []]);
    $this->putJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNotFound();
    $this->deleteJson("/api/v1/habits/{$this->ids[0]}/checks/2026-10-24")->assertNotFound();

    // Another user's habit id cannot be taken over by sending it in a list.
    $this->putJson('/api/v1/habits', ['items' => [['id' => $this->ids[0], 'title' => 'Mine now']]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.id');
    expect(Habit::find($this->ids[0])->title)->toBe('Read');
});
