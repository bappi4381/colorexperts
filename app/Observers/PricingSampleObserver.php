<?php

namespace App\Observers;

use App\Models\PricingSample;
use App\Services\MenuService;
use App\Services\PricingService;

class PricingSampleObserver
{
    public function __construct(
        private PricingService $pricing,
        private MenuService $menus,
    ) {}

    public function saved(PricingSample $pricingSample): void
    {
        $this->forgetCaches($pricingSample);
    }

    public function deleted(PricingSample $pricingSample): void
    {
        $this->forgetCaches($pricingSample);
    }

    private function forgetCaches(PricingSample $pricingSample): void
    {
        $pricingSample->loadMissing(['plan.nodes', 'plan', 'node']);

        if ($pricingSample->plan !== null) {
            $this->pricing->forgetPlan($pricingSample->plan);
        }

        if ($pricingSample->node !== null) {
            $this->pricing->forget((int) $pricingSample->node->division_id);
        } elseif ($pricingSample->plan?->division_id) {
            $this->pricing->forget((int) $pricingSample->plan->division_id);
        }

        $this->menus->forgetAll();
    }
}
