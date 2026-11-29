<?php

namespace App\Http\Requests\Day;

use App\Models\DailyIntention;

class SaveIntentionsRequest extends IntentionDateRequest
{
    /**
     * `items` must be sent, in display order. Blank items are dropped; an empty list clears the day.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'items' => ['present', 'array', 'max:'.DailyIntention::MAX_PER_DAY],
            'items.*' => ['nullable', 'string', 'max:'.DailyIntention::MAX_TEXT_LENGTH],
        ];
    }

    /**
     * @return list<string>
     */
    public function items(): array
    {
        $items = array_map(fn (?string $text) => trim((string) $text), $this->validated('items'));

        return array_values(array_filter($items, fn (string $text) => $text !== ''));
    }
}
