<?php

use App\Models\User;
use App\Services\HabitService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\RowLockRace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Requires independent PostgreSQL connections.');
    }
});

it('saves the later list when two habit lists arrive at the same time', function () {
    $user = User::factory()->create();
    $read = ['id' => (string) Str::uuid(), 'title' => 'Read'];
    $walk = ['id' => (string) Str::uuid(), 'title' => 'Walk'];

    $response = RowLockRace::run($user, 'PUT', '/api/v1/habits', ['items' => [$read, $walk]],
        fn () => app(HabitService::class)->replace($user, [$read]));

    expect($response['status'])->toBe(200)
        ->and($user->habits()->orderBy('position')->pluck('title')->all())->toBe(['Read', 'Walk']);
});
