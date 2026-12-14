<?php

namespace App\Http\Controllers\Concerns;

use App\Rules\CalendarDate;
use Illuminate\Validation\ValidationException;

trait ValidatesPathDate
{
    /** A `{date}` URL segment must be a real calendar date, YYYY-MM-DD. */
    private function assertValidDate(string $date): void
    {
        if (! CalendarDate::isValid($date)) {
            throw ValidationException::withMessages(['date' => __('validation.date_format', ['attribute' => 'date', 'format' => 'Y-m-d'])]);
        }
    }
}
