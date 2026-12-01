<?php

namespace App\Observers;

use App\Models\PricingTier;
use App\Services\MenuService;
use App\Services\PricingService;

class PricingTierObserver
{
    public function __construct(
        private PricingService $pricing,
        private MenuService $menus,
    ) {}

    public function saved(PricingTier $pricingTier): void
    {
        $pricingTier->loadMissing('plan');

        if ($pricingTier->plan) {
            $this->pricing->forgetPlan($pricingTier->plan);
        }

        $this->menus->forgetAll();
    }

    public function deleted(PricingTier $pricingTier): void
    {
        $pricingTier->loadMissing('plan');

        if ($pricingTier->plan) {
            $this->pricing->forgetPlan($pricingTier->plan);
        }

        $this->menus->forgetAll();
    }
}
