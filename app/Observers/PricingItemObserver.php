<?php

namespace App\Observers;

use App\Models\PricingItem;
use App\Services\MenuService;
use App\Services\PricingService;

class PricingItemObserver
{
    public function __construct(
        private PricingService $pricing,
        private MenuService $menus,
    ) {}

    public function saved(PricingItem $pricingItem): void
    {
        $pricingItem->loadMissing('plan');

        if ($pricingItem->plan) {
            $this->pricing->forgetPlan($pricingItem->plan);
        }

        $this->menus->forgetAll();
    }

    public function deleted(PricingItem $pricingItem): void
    {
        $pricingItem->loadMissing('plan');

        if ($pricingItem->plan) {
            $this->pricing->forgetPlan($pricingItem->plan);
        }

        $this->menus->forgetAll();
    }
}
