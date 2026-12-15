<?php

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

it('returns every day in the range, with empty days filled in', function () {
    $walk = (string) Str::uuid();
    $read = (string) Str::uuid();
    $this->putJson('/api/v1/habits', ['items' => [['id' => $walk, 'title' => 'Walk'], ['id' => $read, 'title' => 'Read']]])->assertOk();
    $this->putJson('/api/v1/days/2026-12-13/log', ['water_glasses' => 8, 'mood' => 'bright', 'energy' => 5])->assertOk();
    $this->putJson('/api/v1/days/2026-12-15/log', ['water_glasses' => 3, 'mood' => null, 'energy' => 2])->assertOk();
    $this->putJson("/api/v1/habits/{$walk}/checks/2026-12-13")->assertNoContent();
    $this->putJson("/api/v1/habits/{$read}/checks/2026-12-13")->assertNoContent();
    $this->putJson("/api/v1/habits/{$read}/checks/2026-12-15")->assertNoContent();

    $this->getJson('/api/v1/stats/trackers?from=2026-12-13&to=2026-12-15')->assertOk()
        ->assertExactJson(['data' => [
            'from' => '2026-12-13',
            'to' => '2026-12-15',
            'habits_total' => 2,
            'days' => [
                ['date' => '2026-12-13', 'water_glasses' => 8, 'mood' => 'bright', 'energy' => 5, 'habits_done' => 2],
                ['date' => '2026-12-14', 'water_glasses' => 0, 'mood' => null, 'energy' => null, 'habits_done' => 0],
                ['date' => '2026-12-15', 'water_glasses' => 3, 'mood' => null, 'energy' => 2, 'habits_done' => 1],
            ],
        ]]);
});

it('counts only the ticks of habits the user still has', function () {
    $walk = (string) Str::uuid();
    $this->putJson('/api/v1/habits', ['items' => [['id' => $walk, 'title' => 'Walk']]])->assertOk();
    $this->putJson("/api/v1/habits/{$walk}/checks/2026-12-15")->assertNoContent();
    $this->putJson('/api/v1/habits', ['items' => []])->assertOk();

    $this->getJson('/api/v1/stats/trackers?from=2026-12-15&to=2026-12-15')->assertOk()
        ->assertJsonPath('data.habits_total', 0)
        ->assertJsonPath('data.days.0.habits_done', 0);
});

it('never shows another user\'s trackers', function () {
    $other = User::factory()->create();
    $other->dayLogs()->create(['local_date' => '2026-12-15', 'water_glasses' => 9, 'mood' => 'low', 'energy' => 1]);
    $habit = $other->habits()->create(['title' => 'Theirs', 'position' => 0]);
    $habit->checks()->create(['local_date' => '2026-12-15']);

    $this->getJson('/api/v1/stats/trackers?from=2026-12-15&to=2026-12-15')->assertOk()
        ->assertJsonPath('data.habits_total', 0)
        ->assertJsonPath('data.days.0', ['date' => '2026-12-15', 'water_glasses' => 0, 'mood' => null, 'energy' => null, 'habits_done' => 0]);
});

it('uses the same range rules as the stats summary', function (string $query, string $error) {
    $this->getJson("/api/v1/stats/trackers?{$query}")->assertUnprocessable()->assertJsonValidationErrors($error);
})->with([
    'missing from' => ['to=2026-12-15', 'from'],
    'to before from' => ['from=2026-12-15&to=2026-12-14', 'to'],
    'more than 92 days' => ['from=2026-09-01&to=2026-12-15', 'to'],
]);

it('needs a signed-in user', function () {
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/stats/trackers?from=2026-12-15&to=2026-12-15', ['Authorization' => ''])->assertUnauthorized();
});
