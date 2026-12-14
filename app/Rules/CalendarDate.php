<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A real calendar date written Y-m-d, from year 1 on. Postgres has no year 0, so
 * `date_format:Y-m-d` alone lets 0000-01-01 through to a database error.
 */
class CalendarDate implements ValidationRule
{
    public static function isValid(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }
        $parsed = \DateTime::createFromFormat('!Y-m-d', $value);

        return $parsed !== false && $parsed->format('Y-m-d') === $value && $value >= '0001-01-01';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid($value)) {
            $fail('validation.date_format')->translate(['format' => 'Y-m-d']);
        }
    }
}
