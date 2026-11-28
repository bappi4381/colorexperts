<?php

namespace App\Rules;

use App\Support\ReservedSlugs;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotReservedSlug implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (ReservedSlugs::contains($value)) {
            $fail('This web address is reserved and cannot be used.');
        }
    }
}
