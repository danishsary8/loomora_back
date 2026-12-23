<?php

use App\Models\Todo;
use App\Models\User;
use App\Services\RepeatTodoService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\RowLockRace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Requires independent PostgreSQL connections.');
    }
});

it('creates one next to-do when two devices check off a repeating to-do at the same time', function () {
    $user = User::factory()->create();
    $todo = Todo::factory()->for($user)->create(['due_date' => now()->toDateString(), 'repeat_rule' => ['type' => 'daily']]);

    $response = RowLockRace::run($user, 'POST', "/api/v1/todos/{$todo->id}/done", [],
        fn () => app(RepeatTodoService::class)->checkOff($todo));

    expect($response['status'])->toBe(200)
        ->and($user->todos()->count())->toBe(2)
        ->and($todo->fresh()->next_todo_id)->toBe($user->todos()->whereNull('done_at')->sole()->id);
});
