<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TodoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $user_id
 * @property string $title
 * @property string $category
 * @property string|null $notes
 * @property string $priority
 * @property string|null $parent_id
 * @property array{type: string, days?: list<int>}|null $repeat_rule
 * @property string|null $next_todo_id
 * @property Carbon|null $remind_at
 * @property Carbon|null $remind_dismissed_at
 * @property Carbon|null $reminder_pushed_at
 * @property Carbon|null $due_date
 * @property Carbon|null $done_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Todo> $subtasks
 */
class Todo extends Model
{
    /** @use HasFactory<TodoFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** The fixed set of 6 categories (docs/08 rule 12). */
    public const CATEGORIES = ['study', 'work', 'health', 'life', 'rest', 'other'];

    public const PRIORITIES = ['low', 'normal', 'high'];

    public const DEFAULT_PRIORITY = 'normal';

    public const MAX_NOTES_LENGTH = 2000;

    /** A deleted to-do can be restored for this many days. */
    public const RESTORE_WITHIN_DAYS = 7;

    public const REPEAT_DAILY = 'daily';

    public const REPEAT_WEEKLY = 'weekly';

    /** Snooze lengths offered by a due reminder, in minutes. */
    public const SNOOZE_MINUTES = [5, 10, 30, 60];

    /**
     * Push only reminders that came due this recently; older ones (missed while the scheduler
     * was down, or set before the device subscribed) stay in the in-app list only.
     */
    public const PUSH_WITHIN_MINUTES = 60;

    /** At most this many reminders are returned as due at once. */
    public const MAX_DUE_REMINDERS = 50;

    /** Open to-dos per user (docs/08 rule 11); finished ones do not count (DEC-012). */
    public const MAX_PER_USER = 500;

    /** Overdue items older than this many days are marked "old" (docs/08 rule 2). */
    public const OLD_AFTER_DAYS = 30;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'category',
        'due_date',
        'notes',
        'priority',
        'repeat_rule',
        'remind_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'done_at' => 'datetime',
            'remind_at' => 'datetime',
            'remind_dismissed_at' => 'datetime',
            'reminder_pushed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Todo>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('done_at');
    }

    /** A changed reminder time re-arms in-app and push delivery. */
    protected static function booted(): void
    {
        static::saving(function (Todo $todo) {
            if ($todo->isDirty('remind_at')) {
                $todo->reminder_pushed_at = null;
                if (! $todo->isDirty('remind_dismissed_at')) {
                    $todo->remind_dismissed_at = null;
                }
            }
        });
    }

    /** @return array<string, mixed> */
    protected function getDirtyForUpdate(): array
    {
        $changes = parent::getDirtyForUpdate();
        if (array_key_exists('remind_at', $changes)) {
            // The scheduler can claim the old reminder after this instance was loaded.
            $changes['reminder_pushed_at'] = null;
            $changes['remind_dismissed_at'] = $this->getAttributes()['remind_dismissed_at'] ?? null;
        }

        return $changes;
    }

    /**
     * @return Attribute<Carbon|null, mixed>
     */
    protected function remindAt(): Attribute
    {
        return $this->storedInUtc();
    }

    /**
     * @return Attribute<Carbon|null, mixed>
     */
    protected function remindDismissedAt(): Attribute
    {
        return $this->storedInUtc();
    }

    /**
     * A date-time sent with any UTC offset is stored in UTC.
     *
     * @return Attribute<Carbon|null, mixed>
     */
    private function storedInUtc(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value) => $value === null ? null : $this->fromDateTime(Carbon::parse($value)->utc()),
        );
    }

    /**
     * Stored as {type: daily} or {type: weekly, days: [...]} with days sorted and unique
     * (0 = Monday ... 6 = Sunday, the same numbers as schedule items).
     *
     * @return Attribute<array{type: string, days?: list<int>}|null, array<string, mixed>|null>
     */
    protected function repeatRule(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : json_decode($value, true),
            set: fn (?array $rule) => $rule === null ? null : json_encode(self::normalizeRepeatRule($rule)),
        );
    }

    /**
     * @param  array<string, mixed>  $rule
     * @return array{type: string, days?: list<int>}
     */
    private static function normalizeRepeatRule(array $rule): array
    {
        if ($rule['type'] !== self::REPEAT_WEEKLY) {
            return ['type' => self::REPEAT_DAILY];
        }

        $days = array_values(array_unique(array_map('intval', $rule['days'])));
        sort($days);

        return ['type' => self::REPEAT_WEEKLY, 'days' => $days];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Todo, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Todo::class, 'parent_id');
    }

    /**
     * One level deep only: a subtask never has subtasks of its own.
     *
     * @return HasMany<Todo, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Todo::class, 'parent_id')->orderBy('created_at')->orderBy('id');
    }

    public function isSubtask(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * Soft-deletes the to-do together with its subtasks, all with the same time so a restore
     * brings back exactly those. A next to-do created by a repeat stops pointing here (docs I5).
     */
    public function deleteWithSubtasks(): void
    {
        DB::transaction(function () {
            $deletedAt = now();
            Todo::where('parent_id', $this->id)->update(['deleted_at' => $deletedAt]);
            Todo::where('next_todo_id', $this->id)->update(['next_todo_id' => null]);
            $this->deleted_at = $deletedAt;
            $this->save();
        });
    }

    public function canBeRestored(): bool
    {
        return $this->trashed() && $this->deleted_at->gt(now()->subDays(self::RESTORE_WITHIN_DAYS));
    }

    /** Restores the to-do and the subtasks that were deleted along with it. */
    public function restoreWithSubtasks(): void
    {
        DB::transaction(function () {
            $deletedAt = $this->deleted_at;
            $this->restore();
            Todo::onlyTrashed()->where('parent_id', $this->id)->where('deleted_at', $deletedAt)->restore();
        });
    }

    /**
     * Checks off the to-do and, for a parent, its open subtasks, in one transaction.
     * Idempotent: a second call keeps the original completion time.
     */
    public function markDone(): void
    {
        DB::transaction(function () {
            $this->done_at ??= now();
            $this->save();
            $this->subtasks()->whereNull('done_at')->update(['done_at' => $this->done_at]);
        });
    }

    public function dismissReminder(): void
    {
        $this->remind_dismissed_at ??= now();
        $this->save();
    }

    public function snoozeReminder(int $minutes): void
    {
        $this->remind_at = now()->addMinutes($minutes);
        $this->save();
    }

    /**
     * Undone to-dos whose reminder time has passed and that were not dismissed, oldest first.
     *
     * @param  Builder<Todo>  $query
     */
    public function scopeDueReminders(Builder $query): void
    {
        $query->eligibleReminders()
            ->orderBy('remind_at')
            ->orderBy('id')
            ->limit(self::MAX_DUE_REMINDERS);
    }

    /** @param Builder<Todo> $query */
    public function scopeEligibleReminders(Builder $query): void
    {
        $query->whereNull('done_at')
            ->whereNull('remind_dismissed_at')
            ->where('remind_at', '<=', now());
    }

    /**
     * @param  Builder<Todo>  $query
     */
    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * The Today list for a local date (docs/08 rule 1): due that day,
     * undated and not done, or overdue. Future-dated items are hidden.
     *
     * @param  Builder<Todo>  $query
     */
    public function scopeForToday(Builder $query, CarbonInterface $today): void
    {
        $date = $today->toDateString();

        $query->where(function (Builder $q) use ($date) {
            $q->whereDate('due_date', $date)
                ->orWhere(fn (Builder $q) => $q->whereNull('due_date')->whereNull('done_at'))
                ->orWhere(fn (Builder $q) => $q->whereDate('due_date', '<', $date)->whereNull('done_at'));
        });
    }

    /**
     * Overdue is computed, never stored (docs/08 rule 2). Compares calendar dates, since
     * `due_date` is midnight UTC while `$today` is midnight in the user's time zone.
     */
    public function isOverdueOn(CarbonInterface $today): bool
    {
        return $this->done_at === null
            && $this->due_date !== null
            && $this->due_date->toDateString() < $today->toDateString();
    }

    public function isOldOn(CarbonInterface $today): bool
    {
        return $this->isOverdueOn($today)
            && $this->due_date->toDateString() < $today->copy()->subDays(self::OLD_AFTER_DAYS)->toDateString();
    }
}
