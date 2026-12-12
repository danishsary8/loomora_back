<?php

use App\Models\ScheduleItem;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

// Postgres has no year 0, so a date like 0000-01-01 must be a 422, never a database error.
beforeEach(function () {
    Carbon::setTestNow('2026-10-26 03:00:00');
    $this->user = User::factory()->create(['timezone' => 'Asia/Phnom_Penh']);
    $this->actingAs($this->user, 'sanctum');
    $this->item = ScheduleItem::factory()->for($this->user)->create(['days' => [0, 1, 2, 3, 4, 5, 6], 'starts_on' => '2026-10-01']);
    $this->todo = Todo::factory()->for($this->user)->create();
});

it('refuses year 0 in a body date', function (string $method, Closure $uri, Closure $body, string $field) {
    $this->json($method, $uri($this), $body($this))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'new to-do due date' => ['POST', fn () => '/api/v1/todos', fn () => ['title' => 'T', 'due_date' => '0000-01-01'], 'due_date'],
    'edited to-do due date' => ['PATCH', fn ($t) => "/api/v1/todos/{$t->todo->id}", fn () => ['due_date' => '0000-01-01'], 'due_date'],
    'new item start' => ['POST', fn () => '/api/v1/schedule/items', fn () => ['title' => 'M', 'start_time' => '08:00', 'end_time' => '09:00', 'days' => [0], 'starts_on' => '0000-01-01'], 'starts_on'],
    'edited item end' => ['PATCH', fn ($t) => "/api/v1/schedule/items/{$t->item->id}", fn () => ['ends_on' => '0000-01-01'], 'ends_on'],
    'note date' => ['POST', fn () => '/api/v1/notes', fn ($t) => ['id' => (string) Str::uuid(), 'body' => 'b', 'schedule_item_id' => $t->item->id, 'local_date' => '0000-01-01'], 'local_date'],
    'imported to-do' => ['POST', fn () => '/api/v1/import', fn () => ['todos' => [['id' => (string) Str::uuid(), 'title' => 'T', 'due_date' => '0000-01-01']]], 'todos.0.due_date'],
    'imported check-in' => ['POST', fn () => '/api/v1/import', fn ($t) => ['checkins' => [['id' => (string) Str::uuid(), 'schedule_item_id' => $t->item->id, 'date' => '0000-01-01']]], 'checkins.0.date'],
]);

it('refuses year 0 in a path or query date', function (string $method, Closure $uri, array $body, string $field) {
    $this->json($method, $uri($this), $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'skip exception' => ['PUT', fn ($t) => "/api/v1/schedule/items/{$t->item->id}/exceptions/0000-01-01", ['type' => 'skip'], 'date'],
    'check-in' => ['POST', fn ($t) => "/api/v1/schedule/items/{$t->item->id}/checkins/0000-01-01", [], 'date'],
    'intention' => ['PUT', fn () => '/api/v1/days/0000-01-01/intention', ['text' => 'Focus'], 'date'],
    'week' => ['GET', fn () => '/api/v1/schedule/week?start=0000-01-01', [], 'start'],
]);

it('still accepts year 1 and ordinary dates', function () {
    $this->postJson('/api/v1/todos', ['title' => 'T', 'due_date' => '0001-01-01'])->assertCreated();
    $this->postJson('/api/v1/todos', ['title' => 'T', 'due_date' => '2026-10-26'])->assertCreated();
});
