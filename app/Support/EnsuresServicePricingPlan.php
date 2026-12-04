<?php

namespace App\Support;

use App\Enums\PricingButtonMode;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingMediaType;
use App\Enums\PricingStartsFromMode;
use App\Models\Page;
use App\Models\PricingPlan;

trait EnsuresServicePricingPlan
{
    protected function ensureServicePricingPlan(Page $page): void
    {
        $template = $page->template;

        if ($template === null || ! $template->isServiceTemplate()) {
            return;
        }

        PricingPlan::query()->firstOrCreate(
            ['page_id' => $page->id],
            [
                'division_id' => $page->division_id,
                'title_override' => null,
                'header_color' => null,
                'media_type' => PricingMediaType::BeforeAfter,
                'button_mode' => PricingButtonMode::FreeTrialAndQuote,
                'starts_from_mode' => PricingStartsFromMode::Auto,
                'starts_from' => null,
                'unit_label' => 'per image',
                'is_featured' => false,
                'is_active' => true,
                'display_style' => PricingDisplayStyle::List,
                'factors' => null,
                'factors_note' => null,
            ],
        );
    }
}
