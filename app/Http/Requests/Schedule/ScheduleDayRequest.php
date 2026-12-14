<?php

namespace App\Http\Requests\Schedule;

use App\Rules\CalendarDate;
use Illuminate\Foundation\Http\FormRequest;

class ScheduleDayRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['date' => ['required', new CalendarDate]];
    }
}
