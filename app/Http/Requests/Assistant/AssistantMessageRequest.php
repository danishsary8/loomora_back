<?php

namespace App\Http\Requests\Assistant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssistantMessageRequest extends FormRequest
{
    public const MAX_MESSAGES = 20;

    public const MAX_CONTENT_LENGTH = 2000;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'messages' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_MESSAGES],
            'messages.*' => ['required', 'array:role,content'],
            'messages.*.role' => ['required', 'string', Rule::in(['user', 'assistant'])],
            'messages.*.content' => ['required', 'string', 'min:1', 'max:'.self::MAX_CONTENT_LENGTH],
        ];
    }

    /**
     * Turns alternate, starting and ending with the user.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $roles = array_column($this->input('messages'), 'role');
                $expected = array_map(fn (int $i) => $i % 2 === 0 ? 'user' : 'assistant', array_keys($roles));

                if ($roles !== $expected || end($roles) !== 'user') {
                    $validator->errors()->add('messages', __('assistant.messages_order'));
                }
            },
        ];
    }
}
