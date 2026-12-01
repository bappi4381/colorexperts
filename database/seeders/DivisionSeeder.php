<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Page;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $divisions = [
            [
                'name' => 'Image Editing',
                'slug' => 'image',
                'url_prefix' => null,
                'tagline' => 'Image editing division',
                'accent_color' => '#2563EB',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 0,
                'has_quote' => true,
                'has_payment' => true,
                'has_upload' => true,
                'cta_label' => 'Get a quote',
                'cta_url' => '/get-a-quote',
                'pricing_slug' => 'pricing-plan',
            ],
            [
                'name' => 'Video Production',
                'slug' => 'video',
                'url_prefix' => 'video',
                'tagline' => 'Video production division',
                'accent_color' => '#6D28D9',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 1,
                'has_quote' => true,
                'has_payment' => true,
                'has_upload' => true,
                'cta_label' => 'Get a quote',
                'cta_url' => '/video/get-a-quote',
                'pricing_slug' => 'video-pricing',
            ],
            [
                'name' => 'IT Services',
                'slug' => 'it',
                'url_prefix' => 'it',
                'tagline' => 'IT solutions division',
                'accent_color' => '#0F766E',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 2,
                'has_quote' => false,
                'has_payment' => false,
                'has_upload' => false,
                'cta_label' => 'Talk to us',
                'cta_url' => '/it/contact',
                'pricing_slug' => null,
            ],
        ];

        foreach ($divisions as $division) {
            $pricingSlug = $division['pricing_slug'] ?? null;
            unset($division['pricing_slug']);

            $record = Division::query()->updateOrCreate(
                ['slug' => $division['slug']],
                $division,
            );

            $pricingPageId = null;
            if (filled($pricingSlug)) {
                $pricingPageId = Page::query()->where('slug', $pricingSlug)->value('id');
            }

            // Second pass keeps pricing_page_id null when the page is not seeded yet
            // (DivisionSeeder may run before PageSeeder); MenuSeeder/DatabaseSeeder
            // call syncPricingPages() after pages exist.
            $record->forceFill(['pricing_page_id' => $pricingPageId])->save();
        }
    }

    /**
     * Attach pricing_page_id after pages are seeded (idempotent).
     */
    public static function syncPricingPages(): void
    {
        $map = [
            'image' => 'pricing-plan',
            'video' => 'video-pricing',
            'it' => null,
        ];

        foreach ($map as $slug => $pageSlug) {
            $division = Division::query()->where('slug', $slug)->first();

            if ($division === null) {
                continue;
            }

            $pageId = filled($pageSlug)
                ? Page::query()->where('slug', $pageSlug)->value('id')
                : null;

            $division->forceFill(['pricing_page_id' => $pageId])->save();
        }
    }
}
