<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Controleert of iets een echt Nederlands telefoonnummer is.
 * Goed: 0612345678, 06-12345678, 030 123 4567, +31 6 12345678, 0031612345678
 * Fout: 123, abc, 06123 (te kort)
 */
class Telefoonnummer implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Spaties, streepjes en haakjes mogen, die halen we eerst weg
        $nummer = preg_replace('/[\s\-()]/', '', (string) $value);

        // Daarna: 0 + 9 cijfers, of +31 / 0031 + 9 cijfers (en nooit een 0 direct na de landcode)
        if (! preg_match('/^(0|\+31|0031)[1-9]\d{8}$/', $nummer)) {
            $fail('Vul een geldig Nederlands telefoonnummer in, bijvoorbeeld 06 12345678.');
        }
    }
}
