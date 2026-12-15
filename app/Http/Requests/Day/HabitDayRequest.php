<?php

namespace App\Http\Requests\Day;

use App\Support\LocalDate;
use Carbon\CarbonImmutable;

/** `GET /habits?date=`: the same day rules as a `{date}` route, read from the query. */
class HabitDayRequest extends IntentionDateRequest
{
    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return $this->query();
    }

    public function localDate(): CarbonImmutable
    {
        return LocalDate::startOfDay($this->user(), (string) $this->query('date'));
    }
}
