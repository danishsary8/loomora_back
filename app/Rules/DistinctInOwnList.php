<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Like `distinct`, but only within the list the value sits in. Laravel's `distinct` on a
 * nested wildcard (`schedule_items.*.days.*`) compares every row's list together, so two
 * schedule items on the same weekday were rejected.
 */
class DistinctInOwnList implements DataAwareRule, ValidationRule
{
    /** @var array<mixed> */
    private array $data = [];

    /** @param  array<mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $list = data_get($this->data, Str::beforeLast($attribute, '.'));
        if (! is_array($list)) {
            return;
        }

        $matches = array_filter($list, fn (mixed $item): bool => $item === $value);
        if (count($matches) > 1) {
            $fail('validation.distinct')->translate();
        }
    }
}
