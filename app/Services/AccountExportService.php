<?php

namespace App\Services;

use App\Http\Resources\FocusSessionResource;
use App\Http\Resources\ScheduleItemResource;
use App\Http\Resources\UserResource;
use App\Models\DailyIntention;
use App\Models\DayLog;
use App\Models\Feedback;
use App\Models\FocusSession;
use App\Models\Habit;
use App\Models\HabitCheck;
use App\Models\Note;
use App\Models\ScheduleCheckin;
use App\Models\ScheduleException;
use App\Models\ScheduleItem;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Everything an account holds, as one file. The lists use the row shapes of `POST /import`, so a
 * guest's file and an account's file look the same. Deleted rows, sign-in secrets and push keys
 * are not included.
 */
class AccountExportService
{
    public const FORMAT_VERSION = 1;

    /** @return array<string, mixed> */
    public function export(User $user, Request $request): array
    {
        $itemIds = $user->scheduleItems()->pluck('id')->all();

        return [
            'app' => 'Loomora',
            'format_version' => self::FORMAT_VERSION,
            'exported_at' => now()->toIso8601ZuluString(),
            'account' => (new UserResource($user))->resolve($request),
            'todos' => $this->todos($user),
            'schedule_items' => $this->scheduleItems($user, $request),
            'exceptions' => $this->exceptions($itemIds),
            'checkins' => $this->checkins($itemIds),
            'focus_sessions' => $this->focusSessions($user, $request),
            'notes' => $this->notes($user),
            'daily_intentions' => $this->dailyIntentions($user),
            'day_logs' => $this->dayLogs($user),
            'habits' => $this->habits($user),
            'habit_checks' => $this->habitChecks($user),
            'feedback' => $this->feedback($user),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function scheduleItems(User $user, Request $request): array
    {
        return $user->scheduleItems()->orderBy('created_at')->orderBy('id')->get()
            ->map(fn (ScheduleItem $item) => (new ScheduleItemResource($item))->resolve($request))->all();
    }

    /**
     * @param  list<string>  $itemIds
     * @return list<array<string, mixed>>
     */
    private function exceptions(array $itemIds): array
    {
        return ScheduleException::whereIn('schedule_item_id', $itemIds)->orderBy('date')->orderBy('id')->get()
            ->map(fn (ScheduleException $exception) => [
                'id' => $exception->id,
                'schedule_item_id' => $exception->schedule_item_id,
                'date' => $exception->date,
                'type' => $exception->type,
                'title' => $exception->title,
                'start_time' => ScheduleItem::hhmm($exception->start_time),
                'end_time' => ScheduleItem::hhmm($exception->end_time),
            ])->all();
    }

    /**
     * @param  list<string>  $itemIds
     * @return list<array<string, mixed>>
     */
    private function checkins(array $itemIds): array
    {
        return ScheduleCheckin::whereIn('schedule_item_id', $itemIds)->orderBy('date')->orderBy('id')->get()
            ->map(fn (ScheduleCheckin $checkin) => [
                'id' => $checkin->id,
                'schedule_item_id' => $checkin->schedule_item_id,
                'date' => $checkin->date,
                'done_at' => $checkin->done_at->toIso8601ZuluString(),
            ])->all();
    }

    /** @return list<array<string, mixed>> */
    private function focusSessions(User $user, Request $request): array
    {
        return $user->focusSessions()->orderBy('started_at')->orderBy('id')->get()
            ->map(fn (FocusSession $session) => array_diff_key(
                (new FocusSessionResource($session))->resolve($request),
                ['created_at' => true],
            ))->all();
    }

    /** @return list<array<string, mixed>> */
    private function notes(User $user): array
    {
        return $user->notes()->orderBy('created_at')->orderBy('id')->get()
            ->map(fn (Note $note) => [
                'id' => $note->id,
                'title' => $note->title,
                'body' => $note->body,
                'schedule_item_id' => $note->schedule_item_id,
                'local_date' => $note->schedule_item_id === null ? null : $note->local_date,
                'pinned' => $note->pinned,
                'color' => $note->color,
                'tags' => $note->tags ?? [],
                'created_at' => $note->created_at->toIso8601ZuluString(),
                'updated_at' => $note->updated_at->toIso8601ZuluString(),
            ])->all();
    }

    /** @return list<array{date: string, text: string}> */
    private function dailyIntentions(User $user): array
    {
        return $user->dailyIntentions()->orderBy('local_date')->orderBy('position')->get()
            ->map(fn (DailyIntention $intention) => ['date' => $intention->local_date, 'text' => $intention->text])->all();
    }

    /** @return list<array<string, mixed>> */
    private function dayLogs(User $user): array
    {
        return $user->dayLogs()->orderBy('local_date')->get()
            ->map(fn (DayLog $log) => [
                'date' => $log->local_date,
                'water_glasses' => $log->water_glasses,
                'mood' => $log->mood,
                'energy' => $log->energy,
            ])->all();
    }

    /** @return list<array{id: string, title: string}> */
    private function habits(User $user): array
    {
        return $user->habits()->orderBy('position')->get()
            ->map(fn (Habit $habit) => ['id' => $habit->id, 'title' => $habit->title])->all();
    }

    /** @return list<array{habit_id: string, date: string}> */
    private function habitChecks(User $user): array
    {
        return HabitCheck::whereIn('habit_id', $user->habits()->select('id'))
            ->orderBy('local_date')->orderBy('habit_id')->get()
            ->map(fn (HabitCheck $check) => ['habit_id' => $check->habit_id, 'date' => $check->local_date])->all();
    }

    /** @return list<array{message: string, created_at: string|null}> */
    private function feedback(User $user): array
    {
        return $user->feedback()->orderBy('created_at')->get()
            ->map(fn (Feedback $feedback) => [
                'message' => $feedback->message,
                'created_at' => $feedback->created_at?->toIso8601ZuluString(),
            ])->all();
    }

    /**
     * To-dos and subtasks in one list, parents first.
     *
     * @return list<array<string, mixed>>
     */
    private function todos(User $user): array
    {
        return $user->todos()->orderByRaw('parent_id is not null')->orderBy('created_at')->orderBy('id')->get()
            ->map(fn (Todo $todo) => [
                'id' => $todo->id,
                'title' => $todo->title,
                'category' => $todo->category,
                'due_date' => $todo->due_date?->toDateString(),
                'priority' => $todo->priority,
                'notes' => $todo->notes,
                'parent_id' => $todo->parent_id,
                'repeat_rule' => $todo->repeat_rule,
                'next_todo_id' => $todo->next_todo_id,
                'remind_at' => $todo->remind_at?->toIso8601ZuluString(),
                'remind_dismissed_at' => $todo->remind_dismissed_at?->toIso8601ZuluString(),
                'done_at' => $todo->done_at?->toIso8601ZuluString(),
                'created_at' => $todo->created_at?->toIso8601ZuluString(),
            ])->all();
    }
}
