<?php

namespace App\Rules;

use App\Domain\ChoreSchedule;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A Chore's RRULE is valid when it parses. */
class ValidRrule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! ChoreSchedule::isValid($value)) {
            $fail('The :attribute is not a valid RRULE.');
        }
    }
}
