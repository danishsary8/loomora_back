<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line a user sets for a local day. A day holds up to MAX_PER_DAY, ordered by position.
 *
 * @property string $id
 * @property string $user_id
 * @property string $local_date
 * @property int $position
 * @property string $text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DailyIntention extends Model
{
    use HasUuids;

    public const MAX_TEXT_LENGTH = 200;

    public const MAX_PER_DAY = 5;

    /** How far from the user's today a day may be, in either direction. */
    public const MAX_DAYS_FROM_TODAY = 366;

    /**
     * @var list<string>
     */
    protected $fillable = ['local_date', 'position', 'text'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
