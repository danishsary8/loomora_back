<?php

namespace App\Services\Assistant;

use App\Models\Todo;
use App\Models\User;
use App\Services\ScheduleService;
use App\Services\StatsSummaryService;
use App\Support\LocalDate;
use Carbon\CarbonImmutable;

/**
 * The user's own data sent with each message (design section 4). Never email, note text,
 * to-do notes, feedback or other users' data.
 */
class AssistantContext
{
    public const MAX_TODOS = 50;

    private const MS_PER_MINUTE = 60_000;

    public function __construct(private readonly ScheduleService $schedule, private readonly StatsSummaryService $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $now = CarbonImmutable::now($user->timezone);
        $today = $now->toDateString();

        return [
            'user' => [
                'first_name' => strtok(trim($user->name), ' ') ?: null,
                'time_zone' => $user->timezone,
                'local_date' => $today,
                'weekday' => ScheduleService::weekday($today),
                'local_time' => $now->format('H:i'),
                'time_format' => $user->time_format,
                'week_starts_on' => $user->week_starts_on,
            ],
            'intentions_today' => $user->dailyIntentions()->whereDate('local_date', $today)->orderBy('position')->pluck('text')->all(),
            'todos_today' => $this->todos($user, $today),
            'schedule_next_7_days' => $this->schedule($user, $now),
            'streak' => ['current' => $user->current_streak, 'longest' => $user->longest_streak],
            'last_7_days' => $this->lastWeek($user, $now),
        ];
    }

    /**
     * The Today list: due today, undated and open, or overdue.
     *
     * @return list<array<string, mixed>>
     */
    private function todos(User $user, string $today): array
    {
        $start = LocalDate::startOfDay($user, $today);

        return $user->todos()
            ->topLevel()
            ->forToday($start)
            ->with('subtasks')
            ->orderBy('due_date')
            ->orderBy('created_at')
            ->limit(self::MAX_TODOS)
            ->get()
            ->map(fn (Todo $todo) => [
                'id' => $todo->id,
                'title' => $todo->title,
                'due_date' => $todo->due_date?->toDateString(),
                'category' => $todo->category,
                'priority' => $todo->priority,
                'done' => $todo->done_at !== null,
                'overdue' => $todo->isOverdueOn($start),
                'repeats' => $todo->repeat_rule !== null,
                'subtasks' => $todo->subtasks->map(fn (Todo $subtask) => [
                    'title' => $subtask->title,
                    'done' => $subtask->done_at !== null,
                ])->all(),
            ])
            ->all();
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function schedule(User $user, CarbonImmutable $now): array
    {
        $days = $this->schedule->forRange($user, $now->toDateString(), $now->addDays(6)->toDateString());

        return array_map(fn (array $occurrences) => array_map(fn (array $occurrence) => [
            'title' => $occurrence['title'],
            'start' => $occurrence['start_time'],
            'end' => $occurrence['end_time'],
            'category' => $occurrence['category'],
            'done' => $occurrence['done'],
        ], $occurrences), $days);
    }

    /**
     * Totals for the last 7 local days, today included.
     *
     * @return array<string, int>
     */
    private function lastWeek(User $user, CarbonImmutable $now): array
    {
        $totals = $this->stats->summarize($user, $now->subDays(6)->toDateString(), $now->toDateString())['totals'];

        return [
            'todos_done' => (int) $totals['todos_done'],
            'todos_due' => (int) $totals['todos_due'],
            'focus_minutes' => intdiv((int) $totals['focus_ms'], self::MS_PER_MINUTE),
            'focus_sessions' => (int) $totals['sessions'],
            'schedule_blocks_checked' => (int) $totals['blocks_checked'],
            'planned_block_minutes' => (int) $totals['planned_block_minutes'],
        ];
    }
}
