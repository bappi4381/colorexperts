<?php

namespace App\Observers;

use App\Models\PricingTier;
use App\Services\PricingService;

class PricingTierObserver
{
    public function __construct(private PricingService $pricing) {}

    public function saved(PricingTier $pricingTier): void
    {
        $pricingTier->loadMissing('plan');

        if ($pricingTier->plan) {
            $this->pricing->forgetPlan($pricingTier->plan);
        }
    }

    public function deleted(PricingTier $pricingTier): void
    {
        $pricingTier->loadMissing('plan');

        if ($pricingTier->plan) {
            $this->pricing->forgetPlan($pricingTier->plan);
        }
    }
}
