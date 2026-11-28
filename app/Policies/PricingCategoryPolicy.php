<?php

namespace App\Policies;

use App\Models\PricingCategory;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class PricingCategoryPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, PricingCategory $pricingCategory): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingCategory);
    }

    public function update(User $user, PricingCategory $pricingCategory): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingCategory);
    }

    public function delete(User $user, PricingCategory $pricingCategory): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingCategory);
    }

    public function restore(User $user, PricingCategory $pricingCategory): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingCategory);
    }
}
