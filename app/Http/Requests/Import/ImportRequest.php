<?php

namespace App\Http\Requests\Import;

use App\Http\Requests\Day\SaveDayLogRequest;
use App\Http\Requests\Day\SaveHabitsRequest;
use App\Http\Requests\Focus\StoreFocusSessionRequest;
use App\Http\Requests\NoteRequest;
use App\Http\Requests\Todo\TodoRules;
use App\Models\DailyIntention;
use App\Models\Habit;
use App\Models\Note;
use App\Models\ScheduleCheckin;
use App\Models\ScheduleException;
use App\Models\ScheduleItem;
use App\Models\Todo;
use App\Rules\CalendarDate;
use App\Rules\DistinctInOwnList;
use App\Support\FocusSessionPayload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Guest data import (docs/08 rule 9). Every row carries the UUID the client gave it.
 * All checks run before anything is written.
 */
class ImportRequest extends FormRequest
{
    /** Payload size caps (the R1 per-user limits for to-dos and items, sane caps for the rest). */
    public const MAX_EXCEPTIONS = 5000;

    public const MAX_CHECKINS = 10000;

    public const MAX_INTENTIONS = 1000;

    public const MAX_FOCUS_SESSIONS = 500;

    public const MAX_DAY_LOGS = 1000;

    public const MAX_HABIT_CHECKS = 10000;

    /** @var list<array<string, mixed>> */
    private array $validatedFocusSessions = [];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['sometimes', 'array', 'list', 'max:'.Note::MAX_IMPORT],
            'notes.*.id' => ['required', 'uuid', 'distinct:ignore_case'],
            ...NoteRequest::fields('notes.*.'),
            'notes.*.created_at' => TodoRules::dateTimeRules(),
            'notes.*.updated_at' => TodoRules::dateTimeRules(),

            'todos' => ['sometimes', 'array', 'max:'.Todo::MAX_PER_USER],
            'todos.*.id' => ['required', 'uuid', 'distinct'],
            'todos.*.title' => ['required', 'string', 'min:1', 'max:200'],
            'todos.*.category' => ['sometimes', 'string', Rule::in(Todo::CATEGORIES)],
            'todos.*.due_date' => ['nullable', new CalendarDate],
            'todos.*.done_at' => ['nullable', 'date'],
            'todos.*.notes' => ['nullable', 'string', 'max:'.Todo::MAX_NOTES_LENGTH],
            'todos.*.priority' => ['sometimes', 'string', Rule::in(Todo::PRIORITIES)],
            'todos.*.parent_id' => ['nullable', 'uuid'],
            ...TodoRules::repeatRuleRules('todos.*.repeat_rule'),
            'todos.*.next_todo_id' => ['nullable', 'uuid'],
            'todos.*.remind_at' => TodoRules::dateTimeRules(),
            'todos.*.remind_dismissed_at' => TodoRules::dateTimeRules(),
            'todos.*.created_at' => ['nullable', 'date'],

            'schedule_items' => ['sometimes', 'array', 'max:'.ScheduleItem::MAX_PER_USER],
            'schedule_items.*.id' => ['required', 'uuid', 'distinct'],
            'schedule_items.*.title' => ['required', 'string', 'min:1', 'max:200'],
            'schedule_items.*.category' => ['sometimes', 'string', Rule::in(ScheduleItem::CATEGORIES)],
            'schedule_items.*.start_time' => ['required', 'date_format:H:i'],
            'schedule_items.*.end_time' => ['required', 'date_format:H:i'],
            'schedule_items.*.days' => ['required', 'array', 'min:1', 'max:7'],
            'schedule_items.*.days.*' => ['integer', new DistinctInOwnList, 'between:0,6'],
            'schedule_items.*.starts_on' => ['sometimes', new CalendarDate],
            'schedule_items.*.ends_on' => ['nullable', new CalendarDate],
            'schedule_items.*.created_at' => ['nullable', 'date'],

            'exceptions' => ['sometimes', 'array', 'max:'.self::MAX_EXCEPTIONS],
            'exceptions.*.id' => ['required', 'uuid', 'distinct'],
            'exceptions.*.schedule_item_id' => ['required', 'uuid'],
            'exceptions.*.date' => ['required', new CalendarDate],
            'exceptions.*.type' => ['required', Rule::in([ScheduleException::SKIP, ScheduleException::OVERRIDE])],
            'exceptions.*.title' => ['nullable', 'string', 'min:1', 'max:200'],
            'exceptions.*.start_time' => ['nullable', 'date_format:H:i'],
            'exceptions.*.end_time' => ['nullable', 'date_format:H:i'],

            'focus_sessions' => ['sometimes', 'array', 'list', 'max:'.self::MAX_FOCUS_SESSIONS],
            'focus_sessions.*' => ['array'],
            'focus_sessions.*.id' => ['required', 'uuid', 'distinct:ignore_case'],

            'daily_intentions' => ['sometimes', 'array', 'max:'.self::MAX_INTENTIONS],
            'daily_intentions.*.date' => ['required', new CalendarDate],
            'daily_intentions.*.text' => ['required', 'string', 'min:1', 'max:'.DailyIntention::MAX_TEXT_LENGTH],

            'day_logs' => ['sometimes', 'array', 'list', 'max:'.self::MAX_DAY_LOGS],
            'day_logs.*.date' => ['required', 'distinct', new CalendarDate],
            ...SaveDayLogRequest::fields('day_logs.*.'),

            'habits' => ['sometimes', 'array', 'list', 'max:'.Habit::MAX_PER_USER],
            'habits.*.id' => ['required', 'uuid', 'distinct:ignore_case'],
            'habits.*.title' => SaveHabitsRequest::titleRules(),

            'habit_checks' => ['sometimes', 'array', 'list', 'max:'.self::MAX_HABIT_CHECKS],
            'habit_checks.*.habit_id' => ['required', 'uuid'],
            'habit_checks.*.date' => ['required', new CalendarDate],

            'checkins' => ['sometimes', 'array', 'max:'.self::MAX_CHECKINS],
            'checkins.*.id' => ['required', 'uuid', 'distinct'],
            'checkins.*.schedule_item_id' => ['required', 'uuid'],
            'checkins.*.date' => ['required', new CalendarDate],
            'checkins.*.done_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->checkFocusSessions($validator);
                $this->checkTimesAndDates($validator);
                $this->checkSubtasks($validator);
                $this->checkRepeats($validator);
                $this->checkReferencesAndDuplicates($validator);
                $this->checkOwnership($validator);
                $this->checkHabits($validator);

                if ($validator->errors()->isEmpty()) {
                    $this->checkLimits($validator);
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function importData(): array
    {
        $data = $this->validated();
        if (array_key_exists('focus_sessions', $data)) {
            $data['focus_sessions'] = $this->validatedFocusSessions;
        }

        return $data;
    }

    private function checkFocusSessions(Validator $validator): void
    {
        foreach ($this->input('focus_sessions', []) as $index => $row) {
            $session = ValidatorFactory::make($row, [
                ...StoreFocusSessionRequest::payloadRules(),
                'deleted_at' => ['prohibited'],
            ])->after(function (Validator $session): void {
                if ($session->errors()->isEmpty()) {
                    StoreFocusSessionRequest::validateConsistency($session, FocusSessionPayload::fromInput($session->validated()));
                }
            });

            if ($session->errors()->isEmpty()) {
                $this->validatedFocusSessions[] = $session->validated();

                continue;
            }

            foreach ($session->errors()->messages() as $field => $messages) {
                $validator->errors()->merge(["focus_sessions.{$index}.{$field}" => $messages]);
            }
        }
    }

    private function checkTimesAndDates(Validator $validator): void
    {
        foreach ($this->input('schedule_items', []) as $i => $item) {
            if ($item['start_time'] >= $item['end_time']) {
                $validator->errors()->add("schedule_items.{$i}.end_time", __('schedule.end_after_start'));
            }
            if (! empty($item['ends_on']) && isset($item['starts_on']) && $item['ends_on'] < $item['starts_on']) {
                $validator->errors()->add("schedule_items.{$i}.ends_on", __('schedule.ends_after_starts'));
            }
        }

        foreach ($this->input('exceptions', []) as $i => $exception) {
            if ($exception['type'] !== ScheduleException::OVERRIDE) {
                continue;
            }
            if (empty($exception['title']) && empty($exception['start_time']) && empty($exception['end_time'])) {
                $validator->errors()->add("exceptions.{$i}.type", __('schedule.override_needs_change'));
            }
            if (! empty($exception['start_time']) && ! empty($exception['end_time']) && $exception['start_time'] >= $exception['end_time']) {
                $validator->errors()->add("exceptions.{$i}.end_time", __('schedule.end_after_start'));
            }
        }
    }

    /** A subtask's parent must be a top-level to-do in this payload or one the user already has; it has no date or reminder of its own. */
    private function checkSubtasks(Validator $validator): void
    {
        /** @var list<array<string, mixed>> $todos */
        $todos = $this->input('todos', []);
        $parents = collect($todos)->whereNull('parent_id')->pluck('id')
            ->merge($this->user()->todos()->topLevel()->pluck('id'))->flip();

        foreach ($todos as $i => $todo) {
            if (empty($todo['parent_id'])) {
                continue;
            }
            if (! $parents->has($todo['parent_id'])) {
                $validator->errors()->add("todos.{$i}.parent_id", __('import.unknown_parent'));
            }
            if (! empty($todo['due_date'])) {
                $validator->errors()->add("todos.{$i}.due_date", __('validation.subtask_due_date'));
            }
            if (! empty($todo['remind_at'])) {
                $validator->errors()->add("todos.{$i}.remind_at", __('validation.subtask_reminder'));
            }
        }
    }

    /** A repeating to-do needs a due date; `next_todo_id` must point at a to-do in this payload or one the user has. */
    private function checkRepeats(Validator $validator): void
    {
        /** @var list<array<string, mixed>> $todos */
        $todos = $this->input('todos', []);
        $known = collect($todos)->pluck('id')->merge($this->user()->todos()->pluck('id'))->flip();

        foreach ($todos as $i => $todo) {
            if (! empty($todo['repeat_rule'])) {
                if (! empty($todo['parent_id'])) {
                    $validator->errors()->add("todos.{$i}.repeat_rule", __('validation.subtask_repeat'));
                } elseif (empty($todo['due_date'])) {
                    $validator->errors()->add("todos.{$i}.due_date", __('validation.repeat_needs_due_date'));
                }
            }
            if (! empty($todo['next_todo_id']) && ! $known->has($todo['next_todo_id'])) {
                $validator->errors()->add("todos.{$i}.next_todo_id", __('import.unknown_todo'));
            }
        }
    }

    /** Exceptions and check-ins must point at an item in this payload or one the user already has. */
    private function checkReferencesAndDuplicates(Validator $validator): void
    {
        /** @var list<array<string, mixed>> $items */
        $items = $this->input('schedule_items', []);
        $known = collect($items)->pluck('id')
            ->merge($this->user()->scheduleItems()->pluck('id'))->flip();

        foreach (['exceptions', 'checkins'] as $key) {
            $seen = [];
            foreach ($this->input($key, []) as $i => $row) {
                if (! $known->has($row['schedule_item_id'])) {
                    $validator->errors()->add("{$key}.{$i}.schedule_item_id", __('import.unknown_item'));
                }

                $pair = $row['schedule_item_id'].'|'.$row['date'];
                if (isset($seen[$pair])) {
                    $validator->errors()->add("{$key}.{$i}.date", __('import.duplicate_day'));
                }
                $seen[$pair] = true;
            }
        }
    }

    /** A client id that already belongs to someone else must never be overwritten or reused. */
    private function checkOwnership(Validator $validator): void
    {
        $userId = $this->user()->id;

        $foreign = [
            'todos' => fn (array $ids) => Todo::withTrashed()->whereIn('id', $ids)->where('user_id', '!=', $userId)->pluck('id'),
            'schedule_items' => fn (array $ids) => ScheduleItem::whereIn('id', $ids)->where('user_id', '!=', $userId)->pluck('id'),
            'exceptions' => fn (array $ids) => ScheduleException::whereIn('id', $ids)
                ->whereHas('scheduleItem', fn ($q) => $q->where('user_id', '!=', $userId))->pluck('id'),
            'checkins' => fn (array $ids) => ScheduleCheckin::whereIn('id', $ids)
                ->whereHas('scheduleItem', fn ($q) => $q->where('user_id', '!=', $userId))->pluck('id'),
        ];

        foreach ($foreign as $key => $lookup) {
            $rows = $this->input($key, []);
            $taken = $lookup(array_column($rows, 'id'))->flip();

            foreach ($rows as $i => $row) {
                if ($taken->has($row['id'])) {
                    $validator->errors()->add("{$key}.{$i}.id", __('import.id_taken'));
                }
            }
        }

        // An item id that exists but is not the user's also makes its children unusable.
        /** @var list<array<string, mixed>> $children */
        $children = [...$this->input('exceptions', []), ...$this->input('checkins', [])];
        $foreignItems = ScheduleItem::whereIn('id', collect($children)->pluck('schedule_item_id')->unique())
            ->where('user_id', '!=', $userId)->pluck('id')->flip();
        foreach (['exceptions', 'checkins'] as $key) {
            foreach ($this->input($key, []) as $i => $row) {
                if ($foreignItems->has($row['schedule_item_id'])) {
                    $validator->errors()->add("{$key}.{$i}.schedule_item_id", __('import.unknown_item'));
                }
            }
        }
    }

    /**
     * A habit id another account owns is refused. A tick must point at a habit in this payload or
     * one the user has, once per day. Habits the user already has are not new and do not count
     * toward the limit.
     */
    private function checkHabits(Validator $validator): void
    {
        $user = $this->user();
        $ids = array_map(fn (array $row) => strtolower($row['id']), $this->input('habits', []));
        $foreign = Habit::whereIn('id', $ids)->where('user_id', '!=', $user->id)->pluck('id')->flip();
        $owned = $user->habits()->pluck('id')->flip();

        foreach ($ids as $i => $id) {
            if ($foreign->has($id)) {
                $validator->errors()->add("habits.{$i}.id", __('import.id_taken'));
            }
        }

        $known = collect($ids)->reject(fn (string $id) => $foreign->has($id))->flip()->union($owned);
        $seen = [];
        foreach ($this->input('habit_checks', []) as $i => $row) {
            $habitId = strtolower($row['habit_id']);
            if (! $known->has($habitId)) {
                $validator->errors()->add("habit_checks.{$i}.habit_id", __('import.unknown_habit'));
            }
            $pair = $habitId.'|'.$row['date'];
            if (isset($seen[$pair])) {
                $validator->errors()->add("habit_checks.{$i}.date", __('import.duplicate_day'));
            }
            $seen[$pair] = true;
        }

        $new = collect($ids)->unique()->reject(fn (string $id) => $owned->has($id))->count();
        if ($owned->count() + $new > Habit::MAX_PER_USER) {
            $validator->errors()->add('habits', __('import.habit_limit', ['max' => Habit::MAX_PER_USER]));
        }
    }

    /** Rows the user already has (same id) are not new, so they do not count toward the limit. */
    private function checkLimits(Validator $validator): void
    {
        $user = $this->user();

        if ($this->openManualTodoCount() > Todo::MAX_PER_USER) {
            $validator->errors()->add('todos', __('validation.todo_limit', ['max' => Todo::MAX_PER_USER]));
        }

        $newItems = count($this->input('schedule_items', [])) - $user->scheduleItems()->whereIn('id', array_column($this->input('schedule_items', []), 'id'))->count();
        if ($user->scheduleItems()->count() + $newItems > ScheduleItem::MAX_PER_USER) {
            $validator->errors()->add('schedule_items', __('schedule.limit', ['max' => ScheduleItem::MAX_PER_USER]));
        }
    }

    /**
     * Open manual to-dos the user would have after this import (B-044, DECISIONS I5, I8 and DEC-012).
     *
     * A repeat successor (a to-do another of the user's to-dos points at with `next_todo_id`,
     * deleted ones included) and its subtasks do not count; a `repeat_rule` alone proves nothing.
     * Only new payload rows add links: a row the user already has is skipped, so its links are not
     * written. Finished and deleted to-dos never count, and the ids of deleted ones are not new.
     */
    private function openManualTodoCount(): int
    {
        $user = $this->user();
        /** @var list<array<string, mixed>> $todos */
        $todos = $this->input('todos', []);
        $rows = collect($todos);
        $owned = $user->todos()->withTrashed()->whereIn('id', $rows->pluck('id'))->pluck('id')->flip();
        $new = $rows->reject(fn (array $row) => $owned->has($row['id']));

        $successors = $user->todos()->withTrashed()->whereNotNull('next_todo_id')->pluck('next_todo_id')
            ->merge($new->pluck('next_todo_id')->filter())->flip();
        $isManual = fn (string $id, ?string $parentId) => ! $successors->has($id) && ($parentId === null || ! $successors->has($parentId));

        return $user->todos()->open()->toBase()->get(['id', 'parent_id'])->filter(fn (object $todo) => $isManual($todo->id, $todo->parent_id))->count()
            + $new->filter(fn (array $row) => empty($row['done_at']) && $isManual($row['id'], $row['parent_id'] ?? null))->count();
    }
}
