<?php

use App\Models\DayLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // 10:00 on 2026-10-24 in Phnom Penh (UTC+7).
    Carbon::setTestNow('2026-10-24 03:00:00');
    $this->user = User::factory()->create(['timezone' => 'Asia/Phnom_Penh']);
    $this->actingAs($this->user, 'sanctum');
});

const EMPTY_LOG = ['water_glasses' => 0, 'mood' => null, 'energy' => null];

it('returns an empty log for a day with nothing saved', function () {
    $this->getJson('/api/v1/days/2026-10-24/log')
        ->assertOk()
        ->assertExactJson(['data' => ['date' => '2026-10-24', ...EMPTY_LOG]]);
});

it('saves water, mood and energy and reads them back', function () {
    $log = ['water_glasses' => 3, 'mood' => 'okay', 'energy' => 2];

    $this->putJson('/api/v1/days/2026-10-24/log', $log)
        ->assertOk()
        ->assertExactJson(['data' => ['date' => '2026-10-24', ...$log]]);

    $this->getJson('/api/v1/days/2026-10-24/log')->assertExactJson(['data' => ['date' => '2026-10-24', ...$log]]);
});

it('updates the same row on a second put and keeps days apart', function () {
    $this->putJson('/api/v1/days/2026-10-24/log', ['water_glasses' => 1, 'mood' => 'low', 'energy' => 1])->assertOk();
    $this->putJson('/api/v1/days/2026-10-24/log', ['water_glasses' => 4, 'mood' => 'bright', 'energy' => 5])->assertOk();
    $this->putJson('/api/v1/days/2026-10-25/log', ['water_glasses' => 2, 'mood' => null, 'energy' => null])->assertOk();

    expect(DayLog::count())->toBe(2);
    $this->getJson('/api/v1/days/2026-10-24/log')->assertJsonPath('data.water_glasses', 4)->assertJsonPath('data.mood', 'bright');
    $this->getJson('/api/v1/days/2026-10-25/log')->assertJsonPath('data.mood', null);
});

it('removes the row when the log is cleared back to empty', function () {
    $this->putJson('/api/v1/days/2026-10-24/log', ['water_glasses' => 2, 'mood' => 'good', 'energy' => 3])->assertOk();
    $this->putJson('/api/v1/days/2026-10-24/log', EMPTY_LOG)->assertOk();

    expect(DayLog::count())->toBe(0);
});

it('rejects values out of range', function (array $patch, string $field) {
    $this->putJson('/api/v1/days/2026-10-24/log', [...EMPTY_LOG, ...$patch])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'negative water' => [['water_glasses' => -1], 'water_glasses'],
    'too much water' => [['water_glasses' => 21], 'water_glasses'],
    'fractional water' => [['water_glasses' => 1.5], 'water_glasses'],
    'unknown mood' => [['mood' => 'ecstatic'], 'mood'],
    'energy zero' => [['energy' => 0], 'energy'],
    'energy six' => [['energy' => 6], 'energy'],
]);

it('requires every field on put', function () {
    $this->putJson('/api/v1/days/2026-10-24/log', ['water_glasses' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['mood', 'energy']);
});

it('rejects a day too far from today and an invalid date', function (string $date) {
    $this->getJson("/api/v1/days/{$date}/log")->assertUnprocessable()->assertJsonValidationErrors('date');
})->with(['2028-01-01', '2026-02-30', 'tomorrow']);

it('keeps each user apart and needs a login', function () {
    $this->putJson('/api/v1/days/2026-10-24/log', ['water_glasses' => 5, 'mood' => 'good', 'energy' => 4])->assertOk();

    $this->actingAs(User::factory()->create(['timezone' => 'Asia/Phnom_Penh']), 'sanctum');
    $this->getJson('/api/v1/days/2026-10-24/log')->assertJsonPath('data.water_glasses', 0);

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/days/2026-10-24/log', ['Authorization' => ''])->assertUnauthorized();
});
