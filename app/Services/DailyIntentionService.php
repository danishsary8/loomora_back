<?php

namespace App\Services;

use App\Models\DailyIntention;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Reads and replaces the ordered list of intentions a user has for one local day. */
class DailyIntentionService
{
    /**
     * @return list<string>
     */
    public function forDay(User $user, string $date): array
    {
        return $user->dailyIntentions()
            ->where('local_date', $date)
            ->orderBy('position')
            ->pluck('text')
            ->all();
    }

    /**
     * Makes the day's list exactly `$items`, in order. An empty list clears the day.
     *
     * @param  list<string>  $items
     * @return list<string>
     */
    public function replace(User $user, string $date, array $items): array
    {
        $items = array_slice($items, 0, DailyIntention::MAX_PER_DAY);

        DB::transaction(function () use ($user, $date, $items) {
            $user->lockForWrites();
            $user->dailyIntentions()->where('local_date', $date)->where('position', '>=', count($items))->delete();

            foreach ($items as $position => $text) {
                $user->dailyIntentions()->updateOrCreate(
                    ['local_date' => $date, 'position' => $position],
                    ['text' => $text],
                );
            }
        });

        return $items;
    }
}
