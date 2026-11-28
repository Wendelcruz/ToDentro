<?php

namespace App\Rules;

use App\Support\Br;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Br::validCpf((string) $value)) {
            $fail('CPF inválido.');
        }
    }
}
