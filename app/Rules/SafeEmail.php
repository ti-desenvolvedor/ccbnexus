<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A regra "email" do Laravel 10 aceita CRLF (PKSA-3r5d-mb8f-1qw9, sem patch na 10.x).
 * Recusa qualquer caractere de controle antes de o endereço chegar ao mailer.
 */
class SafeEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            $fail(__('validation.email', ['attribute' => $attribute]));
        }
    }
}
