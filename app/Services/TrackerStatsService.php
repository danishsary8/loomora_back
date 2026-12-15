<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

class TrackerStatsService
{
    /**
     * Every day in `[from, to]`: water, mood, energy and how many of the user's current habits were
     * ticked. A day with nothing logged reads as empty. Habits are counted against today's list,
     * since past lists are not kept.
     *
     * @return array{from: string, to: string, habits_total: int, days: list<array{date: string, water_glasses: int, mood: string|null, energy: int|null, habits_done: int}>}
     */
    public function forRange(User $user, string $from, string $to): array
    {
        $logs = $user->dayLogs()->whereBetween('local_date', [$from, $to])->get()->keyBy('local_date');
        $done = $user->habits()->join('habit_checks', 'habit_checks.habit_id', '=', 'habits.id')
            ->whereBetween('habit_checks.local_date', [$from, $to])
            ->selectRaw('habit_checks.local_date as day, count(*) as total')
            ->groupBy('habit_checks.local_date')
            ->pluck('total', 'day');

        $days = [];
        foreach (CarbonPeriod::create(CarbonImmutable::parse($from), CarbonImmutable::parse($to)) as $day) {
            $date = $day->toDateString();
            $log = $logs->get($date);
            $days[] = [
                'date' => $date,
                'water_glasses' => $log === null ? 0 : $log->water_glasses,
                'mood' => $log?->mood,
                'energy' => $log?->energy,
                'habits_done' => (int) ($done[$date] ?? 0),
            ];
        }

        return ['from' => $from, 'to' => $to, 'habits_total' => $user->habits()->count(), 'days' => $days];
    }
}
