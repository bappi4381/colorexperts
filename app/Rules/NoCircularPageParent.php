<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoCircularPageParent implements ValidationRule
{
    public function __construct(
        private ?int $pageId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || $this->pageId === null) {
            return;
        }

        $parentId = (int) $value;

        if ($parentId === $this->pageId) {
            $fail('A page cannot be its own parent.');

            return;
        }

        $ancestorId = $parentId;
        $guard = 0;

        while ($ancestorId !== null && $guard < 100) {
            if ($ancestorId === $this->pageId) {
                $fail('That parent would create a circular page hierarchy.');

                return;
            }

            $ancestorId = Page::query()->whereKey($ancestorId)->value('parent_id');
            $ancestorId = $ancestorId !== null ? (int) $ancestorId : null;
            $guard++;
        }
    }
}
