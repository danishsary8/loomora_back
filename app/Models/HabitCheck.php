<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One local day on which a habit was done.
 *
 * @property string $id
 * @property string $habit_id
 * @property string $local_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class HabitCheck extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = ['local_date'];

    /**
     * @return BelongsTo<Habit, $this>
     */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
