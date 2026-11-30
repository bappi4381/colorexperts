<?php

namespace App\Observers;

use App\Models\PricingPlan;
use App\Services\PricingService;

class PricingPlanObserver
{
    public function __construct(private PricingService $pricing) {}

    public function saved(PricingPlan $pricingPlan): void
    {
        $this->pricing->forgetPlan($pricingPlan);
    }

    public function deleted(PricingPlan $pricingPlan): void
    {
        $this->pricing->forgetPlan($pricingPlan);
    }
}
