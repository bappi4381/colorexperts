<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Enums\PricingNodeType;
use App\Enums\PricingStartsFromMode;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use Illuminate\Database\Seeder;

class PricingSeeder extends Seeder
{
    /**
     * Seed Image Editing list pricing from design-demo.html and wire home pricing_cards.
     */
    public function run(): void
    {
        $image = Division::image();

        if (! $image) {
            return;
        }

        $definitions = [
            [
                'title' => 'Clipping Path',
                'slug' => 'clipping-path',
                'items' => [
                    ['label' => 'Basic Paths', 'price' => '0.49'],
                    ['label' => 'Simple Paths', 'price' => '0.99'],
                    ['label' => 'Complex Paths', 'price' => '6.90'],
                    ['label' => 'Super Complex Path', 'price' => '7.99'],
                ],
            ],
            [
                'title' => 'Photoshop Shadow',
                'slug' => 'photoshop-shadow',
                'items' => [
                    ['label' => 'Drop Shadow', 'price' => '0.25'],
                    ['label' => 'Natural Shadow', 'price' => '0.99'],
                    ['label' => 'Reflection Shadow', 'price' => '0.49'],
                    ['label' => 'Retain original shadow', 'price' => '0.49'],
                ],
            ],
            [
                'title' => 'Ghost Mannequin Effect',
                'slug' => 'ghost-mannequin-effect',
                'items' => [
                    ['label' => 'Neck Joint', 'price' => '1.49'],
                    ['label' => 'Remove Mannequin', 'price' => '1.49'],
                    ['label' => '3D Ghost Mannequin', 'price' => '1.75'],
                    ['label' => 'Bottom or Sleeves Joint', 'price' => '2.49'],
                ],
            ],
        ];

        PricingNode::query()->where('division_id', $image->id)->delete();

        $group = PricingNode::query()->create([
            'division_id' => $image->id,
            'parent_id' => null,
            'type' => PricingNodeType::Group,
            'title' => 'Image editing',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $planIds = [];

        foreach (array_values($definitions) as $index => $definition) {
            $page = Page::query()->updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'division_id' => $image->id,
                    'title' => $definition['title'],
                    'template' => PageTemplate::Service,
                    'is_home' => false,
                    'blocks' => [],
                    'excerpt' => '[Replace in admin] Short service intro.',
                    'status' => PageStatus::Published,
                    'published_at' => now(),
                    'show_in_menu' => false,
                    'sort_order' => 10 + $index,
                ],
            );

            $plan = PricingPlan::query()->updateOrCreate(
                ['page_id' => $page->id],
                [
                    'division_id' => $image->id,
                    'title_override' => $definition['title'],
                    'header_color' => null,
                    'media_type' => PricingMediaType::BeforeAfter,
                    'button_mode' => PricingButtonMode::FreeTrialAndQuote,
                    'starts_from_mode' => PricingStartsFromMode::Auto,
                    'starts_from' => null,
                    'unit_label' => 'per image',
                    'daily_capacity' => null,
                    'capacity_label' => null,
                    'discount_percent' => null,
                    'is_featured' => $index === 0,
                    'is_active' => true,
                ],
            );

            PricingItem::query()->where('pricing_plan_id', $plan->id)->delete();

            foreach (array_values($definition['items']) as $itemIndex => $item) {
                PricingItem::query()->create([
                    'pricing_plan_id' => $plan->id,
                    'label' => $item['label'],
                    'price' => $item['price'],
                    'note' => null,
                    'is_highlighted' => false,
                    'page_id' => null,
                    'sort_order' => $itemIndex,
                ]);
            }

            PricingNode::query()->create([
                'division_id' => $image->id,
                'parent_id' => $group->id,
                'type' => PricingNodeType::Plan,
                'plan_id' => $plan->id,
                'sort_order' => $index,
                'is_active' => true,
            ]);

            $planIds[] = $plan->id;
        }

        Page::query()->updateOrCreate(
            [
                'division_id' => $image->id,
                'slug' => 'pricing-plan',
            ],
            [
                'title' => 'Pricing',
                'template' => PageTemplate::Pricing,
                'is_home' => false,
                'blocks' => [],
                'excerpt' => 'Prices start from $0.25 per image, with up to 40% discount on bulk orders.',
                'status' => PageStatus::Published,
                'published_at' => now(),
                'show_in_menu' => true,
                'sort_order' => 20,
            ],
        );

        $home = Page::query()
            ->where('division_id', $image->id)
            ->where('is_home', true)
            ->first();

        if (! $home) {
            return;
        }

        $blocks = $home->blocks ?? [];

        foreach ($blocks as $index => $block) {
            if (($block['type'] ?? null) !== 'pricing_cards') {
                continue;
            }

            $blocks[$index]['data']['source'] = 'picked';
            $blocks[$index]['data']['pricing_plan_ids'] = $planIds;
        }

        $home->update(['blocks' => $blocks]);
    }
}
