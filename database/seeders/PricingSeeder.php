<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingButtonMode;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingMediaType;
use App\Enums\PricingNodeType;
use App\Enums\PricingStartsFromMode;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\PricingTier;
use Illuminate\Database\Seeder;

class PricingSeeder extends Seeder
{
    /**
     * Seed Image list pricing (design-demo) and Video tier pricing (home matrix values).
     *
     * To confirm with stakeholders:
     * - Image: Complex Paths $6.90 (some reference pages disagree).
     * - Video Audio Editing: seeded $10/$15/$20 from the home matrix (pricing page elsewhere shows $15/$20/$25).
     */
    public function run(): void
    {
        $this->seedImagePricing();
        $this->seedVideoPricing();
    }

    private function seedImagePricing(): void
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
                    'display_style' => PricingDisplayStyle::List,
                    'factors' => null,
                    'factors_note' => null,
                ],
            );

            PricingItem::query()->where('pricing_plan_id', $plan->id)->delete();
            PricingTier::query()->where('pricing_plan_id', $plan->id)->delete();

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
            $blocks[$index]['data']['layout'] = 'cards';
            $blocks[$index]['data']['pricing_plan_ids'] = $planIds;
        }

        $home->update(['blocks' => $blocks]);
    }

    private function seedVideoPricing(): void
    {
        $video = Division::video();

        if (! $video) {
            return;
        }

        $definitions = [
            [
                'title' => 'Video Editing',
                'slug' => 'video-editing',
                'tiers' => [
                    ['name' => 'Basic', 'price' => '15', 'featured' => false],
                    ['name' => 'Medium', 'price' => '20', 'featured' => true],
                    ['name' => 'Advanced', 'price' => '25', 'featured' => false],
                ],
                'factors' => [
                    'Duration of the Video',
                    'Visual Graphics',
                    'Video Transitions',
                    'Color Grading',
                    'Turn Around Time',
                    'Seamless loop',
                    'Character Design',
                ],
            ],
            [
                // To confirm: home matrix uses 10/15/20; some pricing pages show 15/20/25.
                'title' => 'Audio Editing',
                'slug' => 'audio-editing',
                'tiers' => [
                    ['name' => 'Basic', 'price' => '10', 'featured' => false],
                    ['name' => 'Medium', 'price' => '15', 'featured' => true],
                    ['name' => 'Advanced', 'price' => '20', 'featured' => false],
                ],
                'factors' => [
                    'Duration of the Audio',
                    'Number of Vocals',
                    'Audio Mixing',
                    'Audio Grading',
                ],
            ],
            [
                'title' => 'Story Boarding',
                'slug' => 'story-boarding',
                'tiers' => [
                    ['name' => 'Basic', 'price' => '15', 'featured' => false],
                    ['name' => 'Medium', 'price' => '20', 'featured' => true],
                    ['name' => 'Advanced', 'price' => '25', 'featured' => false],
                ],
                'factors' => [
                    'Type of Script',
                    'Number of frames',
                    'Characters',
                    'Background Details',
                ],
            ],
            [
                'title' => '2D Animation',
                'slug' => '2d-animation',
                'tiers' => [
                    ['name' => 'Basic', 'price' => '15', 'featured' => false],
                    ['name' => 'Medium', 'price' => '20', 'featured' => true],
                    ['name' => 'Advanced', 'price' => '25', 'featured' => false],
                ],
                'factors' => [
                    'Length of the Animation',
                    'Character Rigging',
                    'Details Movements',
                    'Number of Characters',
                ],
            ],
            [
                'title' => '3D Animation',
                'slug' => '3d-animation',
                'tiers' => [
                    ['name' => 'Basic', 'price' => '15', 'featured' => false],
                    ['name' => 'Medium', 'price' => '20', 'featured' => true],
                    ['name' => 'Advanced', 'price' => '25', 'featured' => false],
                ],
                'factors' => [
                    'Length of the Animation',
                    'Character Animation',
                    'Rigging',
                    'Detailed Movement',
                ],
            ],
        ];

        PricingNode::query()->where('division_id', $video->id)->delete();

        $group = PricingNode::query()->create([
            'division_id' => $video->id,
            'parent_id' => null,
            'type' => PricingNodeType::Group,
            'title' => 'Video production',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $planIds = [];

        foreach (array_values($definitions) as $index => $definition) {
            $page = Page::query()->updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'division_id' => $video->id,
                    'title' => $definition['title'],
                    'template' => PageTemplate::Service,
                    'is_home' => false,
                    'blocks' => [],
                    'excerpt' => '[Replace in admin] Short video service intro.',
                    'status' => PageStatus::Published,
                    'published_at' => now(),
                    'show_in_menu' => false,
                    'sort_order' => 10 + $index,
                ],
            );

            $plan = PricingPlan::query()->updateOrCreate(
                ['page_id' => $page->id],
                [
                    'division_id' => $video->id,
                    'title_override' => $definition['title'],
                    'header_color' => null,
                    'media_type' => PricingMediaType::BeforeAfter,
                    'button_mode' => PricingButtonMode::FreeTrialAndQuote,
                    'starts_from_mode' => PricingStartsFromMode::Manual,
                    'starts_from' => $definition['tiers'][0]['price'],
                    'unit_label' => '/hour',
                    'daily_capacity' => null,
                    'capacity_label' => null,
                    'discount_percent' => null,
                    'is_featured' => $index === 0,
                    'is_active' => true,
                    'display_style' => PricingDisplayStyle::Tiers,
                    'factors' => $definition['factors'],
                    'factors_note' => 'Pricing varies based on the following factors:',
                ],
            );

            PricingItem::query()->where('pricing_plan_id', $plan->id)->delete();
            PricingTier::query()->where('pricing_plan_id', $plan->id)->delete();

            foreach (array_values($definition['tiers']) as $tierIndex => $tier) {
                PricingTier::query()->create([
                    'pricing_plan_id' => $plan->id,
                    'name' => $tier['name'],
                    'price' => $tier['price'],
                    'unit' => '/hour',
                    'is_featured' => (bool) $tier['featured'],
                    'sort_order' => $tierIndex,
                ]);
            }

            PricingNode::query()->create([
                'division_id' => $video->id,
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
                'division_id' => $video->id,
                'slug' => 'video-pricing',
            ],
            [
                'title' => 'Pricing',
                'template' => PageTemplate::Pricing,
                'is_home' => false,
                'blocks' => [],
                'excerpt' => 'Hourly tiers for video, audio, and animation services.',
                'status' => PageStatus::Published,
                'published_at' => now(),
                'show_in_menu' => true,
                'sort_order' => 20,
            ],
        );

        $home = Page::query()
            ->where('division_id', $video->id)
            ->where('is_home', true)
            ->first();

        if (! $home) {
            return;
        }

        $blocks = $home->blocks ?? [];
        $hasMatrix = false;

        foreach ($blocks as $index => $block) {
            if (($block['type'] ?? null) !== 'pricing_cards') {
                continue;
            }

            $hasMatrix = true;
            $blocks[$index]['data']['source'] = 'picked';
            $blocks[$index]['data']['layout'] = 'matrix';
            $blocks[$index]['data']['pricing_plan_ids'] = $planIds;
            $blocks[$index]['data']['section_title'] = 'How we quote';
            $blocks[$index]['data']['bulk_discount_note'] = '20% Off on Bulk Video Editing Services';
            $blocks[$index]['data']['view_all_label'] = 'View all pricing';
            $blocks[$index]['data']['view_all_url'] = '/video-pricing';
        }

        if (! $hasMatrix) {
            array_splice($blocks, 3, 0, [[
                'type' => 'pricing_cards',
                'data' => [
                    'eyebrow' => 'Pricing',
                    'section_title' => 'How we quote',
                    'intro_text' => '',
                    'source' => 'picked',
                    'layout' => 'matrix',
                    'pricing_plan_ids' => $planIds,
                    'bulk_discount_note' => '20% Off on Bulk Video Editing Services',
                    'view_all_label' => 'View all pricing',
                    'view_all_url' => '/video-pricing',
                    'quote_label' => 'Get a Quote',
                    'background' => 'light_gray',
                ],
            ]]);
        }

        $home->update(['blocks' => $blocks]);
    }
}
