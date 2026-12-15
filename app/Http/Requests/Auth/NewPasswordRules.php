<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Validation\Rules\Password;

/** Rules for a password the user chooses, shared by sign-up and password reset. */
final class NewPasswordRules
{
    /** bcrypt reads only this many bytes; anything after it would be ignored when signing in. */
    public const MAX_BYTES = 72;

    /**
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return [
            'required',
            'string',
            Password::min(8),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && strlen($value) > self::MAX_BYTES) {
                    $fail(__('validation.password_too_long'));
                }
            },
        ];
    }
}
