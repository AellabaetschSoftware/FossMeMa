<?php

namespace App\Rules;

use AbcAeffchen\SepaUtilities\SepaUtilities;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        // SepaUtilities strips whitespace itself and checks format and checksum
        if (SepaUtilities::checkIBAN((string) $value) === false) {
            $fail('Die eingegebene IBAN ist ungültig.');
        }
    }
}
