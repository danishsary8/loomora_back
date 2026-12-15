<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A daily habit on the user's checklist, ordered by position. Each day it is ticked has a HabitCheck.
 *
 * @property string $id
 * @property string $user_id
 * @property string $title
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Habit extends Model
{
    use HasUuids;

    public const MAX_TITLE_LENGTH = 120;

    public const MAX_PER_USER = 10;

    /**
     * @var list<string>
     */
    protected $fillable = ['title', 'position'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<HabitCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(HabitCheck::class);
    }
}
