<?php

namespace App\Observers;

use App\Models\PricingItem;
use App\Services\PricingService;

class PricingItemObserver
{
    public function __construct(private PricingService $pricing) {}

    public function saved(PricingItem $pricingItem): void
    {
        $pricingItem->loadMissing('plan');

        if ($pricingItem->plan) {
            $this->pricing->forgetPlan($pricingItem->plan);
        }
    }

    public function deleted(PricingItem $pricingItem): void
    {
        $pricingItem->loadMissing('plan');

        if ($pricingItem->plan) {
            $this->pricing->forgetPlan($pricingItem->plan);
        }
    }
}
