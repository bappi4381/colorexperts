<?php

namespace App\Policies;

use App\Models\PricingPlan;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class PricingPlanPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, PricingPlan $pricingPlan): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingPlan);
    }

    public function update(User $user, PricingPlan $pricingPlan): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingPlan);
    }

    public function delete(User $user, PricingPlan $pricingPlan): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingPlan);
    }

    public function restore(User $user, PricingPlan $pricingPlan): bool
    {
        return $this->canAccessDivisionScoped($user, $pricingPlan);
    }
}
