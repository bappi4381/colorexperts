<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniqueHomePerDivision implements ValidationRule
{
    public function __construct(
        private mixed $divisionId = null,
        private ?int $ignorePageId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $query = Page::query()->where('is_home', true);

        $divisionId = $this->normalizeDivisionId($this->divisionId);

        if ($divisionId === null) {
            $query->whereNull('division_id');
        } else {
            $query->where('division_id', $divisionId);
        }

        if ($this->ignorePageId !== null) {
            $query->whereKeyNot($this->ignorePageId);
        }

        if ($query->exists()) {
            $fail('Only one home page is allowed per division (including shared).');
        }
    }

    private function normalizeDivisionId(mixed $divisionId): ?int
    {
        if ($divisionId === null || $divisionId === '' || $divisionId === 'null') {
            return null;
        }

        return (int) $divisionId;
    }
}
