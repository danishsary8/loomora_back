<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * When the account's running Focus countdown phase ends, for a push while the app is closed.
 * A paused or finished timer keeps its row with no end time, so late, older updates stay ignored.
 *
 * @property string $user_id
 * @property string $session_id
 * @property int $revision
 * @property string $phase
 * @property Carbon|null $ends_at
 * @property Carbon|null $pushed_at
 */
class FocusAlarm extends Model
{
    public const PHASES = ['focus', 'short_break', 'long_break'];

    /** The longest countdown phase: a 240-minute custom focus. */
    public const MAX_REMAINING_MS = 240 * 60_000;

    /** An alarm the scheduler reaches later than this is no longer worth a notification. */
    public const PUSH_WITHIN_MINUTES = 10;

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = ['user_id', 'session_id', 'revision', 'phase', 'ends_at', 'pushed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['revision' => 'integer', 'ends_at' => 'datetime', 'pushed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Alarms whose phase ended recently and have not been pushed yet.
     *
     * @param  Builder<FocusAlarm>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->whereNull('pushed_at')
            ->where('ends_at', '<=', now())
            ->where('ends_at', '>=', now()->subMinutes(self::PUSH_WITHIN_MINUTES));
    }
}
