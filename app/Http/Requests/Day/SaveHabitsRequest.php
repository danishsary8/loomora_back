<?php

namespace App\Http\Requests\Day;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveHabitsRequest extends FormRequest
{
    /**
     * `items` is the whole list in display order; habits left out are removed with their ticks.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'list', 'max:'.Habit::MAX_PER_USER],
            'items.*.id' => ['required', 'uuid', 'distinct:ignore_case'],
            'items.*.title' => self::titleRules(),
        ];
    }

    /**
     * A habit title: not blank, at most MAX_TITLE_LENGTH. Also used by the guest import.
     *
     * @return list<string>
     */
    public static function titleRules(): array
    {
        return ['required', 'string', 'regex:/\S/', 'max:'.Habit::MAX_TITLE_LENGTH];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $ids = array_map(fn (array $item) => strtolower($item['id']), $this->validated('items'));
                $taken = Habit::whereIn('id', $ids)->where('user_id', '!=', $this->user()->id)->pluck('id')->all();
                foreach ($ids as $i => $id) {
                    if (in_array($id, $taken, true)) {
                        $validator->errors()->add("items.{$i}.id", __('validation.habit_id_taken'));
                    }
                }
            },
        ];
    }

    /**
     * @return list<array{id: string, title: string}>
     */
    public function items(): array
    {
        return array_map(
            fn (array $item) => ['id' => strtolower($item['id']), 'title' => trim($item['title'])],
            $this->validated('items'),
        );
    }
}
