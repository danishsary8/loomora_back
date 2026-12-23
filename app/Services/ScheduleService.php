<?php

namespace App\Services;

use App\Models\ScheduleException;
use App\Models\ScheduleItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Turns repeat definitions into concrete occurrences (docs/08 rules 4, 6 and 7).
 *
 * An occurrence is a plain array:
 * item_id, date, title, category, start_time, end_time (HH:MM), done, overridden.
 */
class ScheduleService
{
    /** Weekday number used by the API: 0 = Monday ... 6 = Sunday. */
    public static function weekday(CarbonImmutable|string $date): int
    {
        return CarbonImmutable::parse($date)->dayOfWeekIso - 1;
    }

    /** Rule 4 before exceptions: does the repeat definition itself match this date? */
    public function matchesRule(ScheduleItem $item, string $date): bool
    {
        return self::ruleCovers($item->starts_on->toDateString(), $item->ends_on?->toDateString(), $item->days, $date, self::weekday($date));
    }

    /** @param  list<int>  $days */
    private static function ruleCovers(string $startsOn, ?string $endsOn, array $days, string $date, int $weekday): bool
    {
        return $date >= $startsOn && ($endsOn === null || $date <= $endsOn) && in_array($weekday, $days, true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forDate(User $user, string $date): array
    {
        return $this->forRange($user, $date, $date)[$date];
    }

    /**
     * Occurrences for every date from $from to $to (inclusive), keyed by date.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function forRange(User $user, string $from, string $to): array
    {
        $items = $this->itemsInRange($user, $from, $to)
            ->with([
                'exceptions' => fn ($q) => $q->whereBetween('date', [$from, $to]),
                'checkins' => fn ($q) => $q->whereBetween('date', [$from, $to]),
            ])
            ->get()
            // Read once per item: casts and lookups repeated for every day of a long range add up.
            ->map(fn (ScheduleItem $item) => [
                'item' => $item,
                'starts_on' => $item->starts_on->toDateString(),
                'ends_on' => $item->ends_on?->toDateString(),
                'days' => $item->days,
                'exceptions' => $item->exceptions->keyBy('date')->all(),
                'done' => $item->checkins->keyBy('date')->all(),
            ]);

        $result = [];
        $end = CarbonImmutable::parse($to);
        for ($day = CarbonImmutable::parse($from); $day->lte($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $weekday = self::weekday($day);
            $result[$date] = [];

            foreach ($items as $row) {
                if (! self::ruleCovers($row['starts_on'], $row['ends_on'], $row['days'], $date, $weekday)) {
                    continue;
                }

                $exception = $row['exceptions'][$date] ?? null;
                if ($exception?->type === ScheduleException::SKIP) {
                    continue;
                }

                $result[$date][] = $this->occurrence($row['item'], $date, $exception, isset($row['done'][$date]));
            }

            usort($result[$date], fn ($a, $b) => [$a['start_time'], $a['title']] <=> [$b['start_time'], $b['title']]);
        }

        return $result;
    }

    /**
     * The dates from $from to $to (inclusive) with at least one occurrence, as keys. Same rules as
     * `forRange`, without building the occurrences: the streak asks for more than a year at a time.
     *
     * @return array<string, true>
     */
    public function plannedDates(User $user, string $from, string $to): array
    {
        $items = $this->itemsInRange($user, $from, $to)
            ->with(['exceptions' => fn ($q) => $q->whereBetween('date', [$from, $to])->where('type', ScheduleException::SKIP)])
            ->get()
            ->map(fn (ScheduleItem $item) => [
                'starts_on' => $item->starts_on->toDateString(),
                'ends_on' => $item->ends_on?->toDateString(),
                'days' => $item->days,
                'skipped' => $item->exceptions->keyBy('date')->all(),
            ]);

        $dates = [];
        $end = CarbonImmutable::parse($to);
        for ($day = CarbonImmutable::parse($from); $day->lte($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $weekday = self::weekday($day);

            foreach ($items as $row) {
                if (! isset($row['skipped'][$date]) && self::ruleCovers($row['starts_on'], $row['ends_on'], $row['days'], $date, $weekday)) {
                    $dates[$date] = true;
                    break;
                }
            }
        }

        return $dates;
    }

    /** @return HasMany<ScheduleItem, User> */
    private function itemsInRange(User $user, string $from, string $to): HasMany
    {
        return $user->scheduleItems()
            ->where('starts_on', '<=', $to)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $from));
    }

    /**
     * Rule 6. $time is the current local time (HH:MM). Both values are null when there is
     * nothing to show ("Free" / "Nothing more today" are display text for the client).
     *
     * @return array{now: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public function nowAndNext(User $user, string $date, string $time): array
    {
        $now = null;
        $next = null;

        foreach ($this->forDate($user, $date) as $occurrence) {
            if ($occurrence['start_time'] <= $time && $time < $occurrence['end_time']) {
                $now = $occurrence; // sorted by start, so the latest-starting overlap wins
            } elseif ($occurrence['start_time'] > $time && $next === null) {
                $next = $occurrence;
            }
        }

        return ['now' => $now, 'next' => $next];
    }

    /**
     * @return array<string, mixed>
     */
    private function occurrence(ScheduleItem $item, string $date, ?ScheduleException $exception, bool $done): array
    {
        return [
            'item_id' => $item->id,
            'date' => $date,
            'title' => $exception->title ?? $item->title,
            'category' => $item->category,
            'start_time' => ScheduleItem::hhmm($exception->start_time ?? $item->start_time),
            'end_time' => ScheduleItem::hhmm($exception->end_time ?? $item->end_time),
            'done' => $done,
            'overridden' => $exception !== null,
        ];
    }
}
