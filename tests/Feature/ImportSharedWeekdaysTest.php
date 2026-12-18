<?php

use App\Models\ScheduleItem;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
});

function weekdayItem(array $days): array
{
    return ['id' => (string) Str::uuid(), 'title' => 'Class', 'start_time' => '08:00', 'end_time' => '09:00', 'days' => $days, 'starts_on' => '2026-12-14'];
}

function weeklyTodo(array $days): array
{
    return ['id' => (string) Str::uuid(), 'title' => 'Gym', 'due_date' => '2026-12-14', 'repeat_rule' => ['type' => 'weekly', 'days' => $days]];
}

it('imports two schedule items that share a weekday', function () {
    $this->postJson('/api/v1/import', ['schedule_items' => [weekdayItem([0, 2]), weekdayItem([0, 4])]])
        ->assertOk()
        ->assertJsonPath('data.schedule_items.created', 2);

    expect(ScheduleItem::count())->toBe(2);
});

it('imports two weekly to-dos that repeat on the same day', function () {
    $this->postJson('/api/v1/import', ['todos' => [weeklyTodo([1]), weeklyTodo([1, 3])]])
        ->assertOk()
        ->assertJsonPath('data.todos.created', 2);

    expect(Todo::count())->toBe(2);
});

it('still rejects a day listed twice in one schedule item', function () {
    $this->postJson('/api/v1/import', ['schedule_items' => [weekdayItem([0]), weekdayItem([3, 3])]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['schedule_items.1.days.0', 'schedule_items.1.days.1'])
        ->assertJsonMissingValidationErrors('schedule_items.0.days.0');

    expect(ScheduleItem::count())->toBe(0);
});

it('still rejects a day listed twice in one weekly to-do', function () {
    $this->postJson('/api/v1/import', ['todos' => [weeklyTodo([2]), weeklyTodo([2, 2])]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('todos.1.repeat_rule.days.0')
        ->assertJsonMissingValidationErrors('todos.0.repeat_rule.days.0');
});
