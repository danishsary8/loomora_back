<?php

namespace App\Http\Requests\Day;

use App\Models\DayLog;
use Illuminate\Validation\Rule;

class SaveDayLogRequest extends IntentionDateRequest
{
    /**
     * Every field is sent; `mood` and `energy` may be null.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), ...self::fields()];
    }

    /**
     * The log's fields, also used by the guest import (`day_logs.*.`).
     *
     * @return array<string, mixed>
     */
    public static function fields(string $prefix = ''): array
    {
        return [
            $prefix.'water_glasses' => ['required', 'integer', 'min:0', 'max:'.DayLog::MAX_WATER_GLASSES],
            $prefix.'mood' => ['present', 'nullable', 'string', Rule::in(DayLog::MOODS)],
            $prefix.'energy' => ['present', 'nullable', 'integer', 'min:1', 'max:'.DayLog::MAX_ENERGY],
        ];
    }

    /**
     * @return array{water_glasses: int, mood: string|null, energy: int|null}
     */
    public function log(): array
    {
        $energy = $this->validated('energy');

        return [
            'water_glasses' => (int) $this->validated('water_glasses'),
            'mood' => $this->validated('mood'),
            'energy' => $energy === null ? null : (int) $energy,
        ];
    }
}
