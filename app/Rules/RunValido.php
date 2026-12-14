<?php

namespace App\Rules;

use App\Support\Run;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RunValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Run::esValido($value)) {
            $fail('El RUN ingresado no es válido. Revise el número y el dígito verificador (ej.: 12.345.678-5).');
        }
    }
}
