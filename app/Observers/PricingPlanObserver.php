<?php

namespace App\Observers;

use App\Models\PricingPlan;
use App\Services\MenuService;
use App\Services\PricingService;

class PricingPlanObserver
{
    public function __construct(
        private PricingService $pricing,
        private MenuService $menus,
    ) {}

    public function saved(PricingPlan $pricingPlan): void
    {
        $this->pricing->forgetPlan($pricingPlan);
        $this->menus->forgetAll();
    }

    public function deleted(PricingPlan $pricingPlan): void
    {
        $this->pricing->forgetPlan($pricingPlan);
        $this->menus->forgetAll();
    }
}
