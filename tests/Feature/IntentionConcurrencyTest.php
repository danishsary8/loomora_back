<?php

use App\Models\User;
use App\Services\DailyIntentionService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\RowLockRace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Requires independent PostgreSQL connections.');
    }
});

it('never mixes two intention lists saved at the same time', function () {
    $user = User::factory()->create();
    $today = now()->toDateString();

    $response = RowLockRace::run($user, 'PUT', "/api/v1/days/{$today}/intentions", ['items' => ['Rest']],
        fn () => app(DailyIntentionService::class)->replace($user, $today, ['Read', 'Walk']));

    expect($response['status'])->toBe(200)
        ->and(app(DailyIntentionService::class)->forDay($user, $today))->toBe(['Rest']);
});
