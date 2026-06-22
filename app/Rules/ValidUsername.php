<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidUsername implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;

        // Approved characters: letters, numbers, underscore, period.
        if (! preg_match('/^[a-zA-Z0-9_.]+$/', $value)) {
            $fail('Usernames may only contain letters, numbers, underscores, and periods.');

            return;
        }

        if (in_array(strtolower($value), User::RESERVED_USERNAMES, true)) {
            $fail('That username is reserved and cannot be used.');
        }
    }
}
