<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A user's water, mood and energy for one local day. A day with nothing logged has no row.
 *
 * @property string $id
 * @property string $user_id
 * @property string $local_date
 * @property int $water_glasses
 * @property string|null $mood
 * @property int|null $energy
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DayLog extends Model
{
    use HasUuids;

    public const MAX_WATER_GLASSES = 20;

    /** The daily goal the Today card shows ("3 of 8 glasses"). */
    public const WATER_GOAL = 8;

    /** Lowest to highest. */
    public const MOODS = ['heavy', 'low', 'okay', 'good', 'bright'];

    public const MAX_ENERGY = 5;

    /**
     * @var list<string>
     */
    protected $fillable = ['local_date', 'water_glasses', 'mood', 'energy'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['water_glasses' => 'integer', 'energy' => 'integer'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
