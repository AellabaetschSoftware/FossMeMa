<?php

namespace App\Rules;

use Closure;
use Iban\Validation\Iban;
use Iban\Validation\Validator;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        // Leerzeichen entfernen fuer Validierung
        $cleaned = str_replace(' ', '', $value);

        $validator = new Validator;
        $iban = new Iban($cleaned);

        if (! $validator->validate($iban)) {
            $fail('Die eingegebene IBAN ist ungueltig.');
        }
    }
}
