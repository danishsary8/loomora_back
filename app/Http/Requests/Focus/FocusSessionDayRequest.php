<?php

namespace App\Http\Requests\Focus;

use App\Rules\CalendarDate;
use Illuminate\Foundation\Http\FormRequest;

/** `?date=` for one local day of Focus sessions. */
class FocusSessionDayRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', new CalendarDate],
        ];
    }
}
