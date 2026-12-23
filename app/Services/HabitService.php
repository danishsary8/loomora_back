<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HabitService
{
    /**
     * The user's habits in order, each with whether it was done on `$date`.
     *
     * @return list<array{id: string, title: string, done: bool}>
     */
    public function forDay(User $user, string $date): array
    {
        return $user->habits()
            ->orderBy('position')
            ->withExists(['checks as done' => fn ($checks) => $checks->where('local_date', $date)])
            ->get()
            ->map(fn (Habit $habit) => ['id' => $habit->id, 'title' => $habit->title, 'done' => (bool) $habit->getAttribute('done')])
            ->values()
            ->all();
    }

    /**
     * Makes `$items` the user's whole list, keeping the ticks of habits that stay.
     *
     * @param  list<array{id: string, title: string}>  $items
     */
    public function replace(User $user, array $items): void
    {
        DB::transaction(function () use ($user, $items) {
            $user->lockForWrites();
            $user->habits()->whereNotIn('id', array_column($items, 'id'))->delete();
            foreach ($items as $position => $item) {
                $habit = $user->habits()->find($item['id']) ?? new Habit;
                $habit->id = $item['id'];
                $habit->user_id = $user->id;
                $habit->fill(['title' => $item['title'], 'position' => $position])->save();
            }
        });
    }

    public function check(Habit $habit, string $date): void
    {
        $habit->checks()->firstOrCreate(['local_date' => $date]);
    }

    public function uncheck(Habit $habit, string $date): void
    {
        $habit->checks()->where('local_date', $date)->delete();
    }
}
