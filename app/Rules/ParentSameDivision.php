<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ParentSameDivision implements ValidationRule
{
    public function __construct(
        private mixed $divisionId = null,
        private ?int $ignorePageId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $parent = Page::query()->find($value);

        if (! $parent) {
            return;
        }

        $pageDivisionId = $this->normalizeDivisionId($this->divisionId);
        $parentDivisionId = $this->normalizeDivisionId($parent->division_id);

        if ($pageDivisionId !== $parentDivisionId) {
            $fail('The parent page must belong to the same division (or both be shared).');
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
