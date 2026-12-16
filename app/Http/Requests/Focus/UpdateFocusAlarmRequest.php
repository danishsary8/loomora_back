<?php

namespace App\Http\Requests\Focus;

use App\Models\FocusAlarm;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFocusAlarmRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'session_id' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:0', 'max:1000000'],
            'remaining_ms' => ['present', 'nullable', 'integer', 'min:1', 'max:'.FocusAlarm::MAX_REMAINING_MS],
            'phase' => ['required_with:remaining_ms', 'nullable', Rule::in(FocusAlarm::PHASES)],
        ];
    }
}
