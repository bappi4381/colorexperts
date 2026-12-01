<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingButtonMode;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingMediaType;
use App\Enums\PricingStartsFromMode;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingPlan;
use Illuminate\Database\Seeder;

class MenuPagesSeeder extends Seeder
{
    public function run(): void
    {
        $image = Division::image();
        $video = Division::video();
        $it = Division::it();

        if ($image) {
            $this->seedImageMenuPages($image);
            $this->seedSharedContentPages($image, prefix: '');
        }

        if ($video) {
            $this->seedVideoMenuPages($video);
            $this->seedSharedContentPages($video, prefix: 'video-');
        }

        if ($it) {
            $this->seedItMenuPages($it);
            $this->seedSharedContentPages($it, prefix: 'it-');
        }

        $this->seedOfferPages($image);
    }

    private function seedImageMenuPages(Division $division): void
    {
        $hubs = [
            [
                'slug' => 'remove-background-from-images',
                'title' => 'Remove Background From Images',
                'children' => [
                    ['slug' => 'clipping-path-service', 'title' => 'Clipping Path Service'],
                    ['slug' => 'ghost-mannequin-effects-photoshop', 'title' => 'Ghost Mannequin Effect'],
                    ['slug' => 'photoshop-masking-services', 'title' => 'Photoshop Image Masking'],
                    ['slug' => 'photoshop-shadow-creation', 'title' => 'Photoshop Shadow Service'],
                ],
            ],
            [
                'slug' => 'professional-photo-retouching',
                'title' => 'Professional Photo Retouching',
                'children' => [
                    ['slug' => 'photo-restoration-service', 'title' => 'Photo Restoration Service'],
                    ['slug' => 'photoshop-color-correction', 'title' => 'Photoshop Color Correction'],
                    ['slug' => 'high-end-photo-retouching', 'title' => 'High End Photo Retouching'],
                    ['slug' => 'image-blending-service', 'title' => 'Image Blending Service'],
                    ['slug' => 'photo-retouching-service', 'title' => 'Photo Retouching Service'],
                ],
            ],
            [
                'slug' => 'photography-post-production',
                'title' => 'Photography Post Production',
                'children' => [
                    ['slug' => 'product-photo-editing', 'title' => 'Product Photo Editing'],
                    ['slug' => 'fashion-photo-retouching', 'title' => 'Fashion Photo Retouching'],
                    ['slug' => 'wedding-photo-retouching', 'title' => 'Wedding Photo Retouching'],
                    ['slug' => 'real-estate-photo-editing', 'title' => 'Real Estate Photo Editing'],
                ],
            ],
            [
                'slug' => 'creative-editing-services',
                'title' => 'Creative Editing Services',
                'children' => [
                    ['slug' => 'creative-photo-manipulation', 'title' => 'Creative Photo Manipulation'],
                    ['slug' => '3d-modeling-services', 'title' => '3D Modeling Services'],
                    ['slug' => 'desktop-publishing', 'title' => 'Desktop Publishing'],
                    ['slug' => 'video-editing-and-post-production-services', 'title' => 'Video Editing and Post Production Services'],
                ],
            ],
            [
                'slug' => 'vector-illustration-conversion',
                'title' => 'Vector Illustration & Conversion',
                'children' => [
                    ['slug' => 'raster-to-vector-conversion', 'title' => 'Raster to Vector Conversion'],
                    ['slug' => 'vector-line-drawing-artwork', 'title' => 'Vector Line Drawing & Artwork'],
                ],
            ],
        ];

        foreach ($hubs as $index => $hub) {
            $parent = $this->upsertPage(
                division: $division,
                slug: $hub['slug'],
                title: $hub['title'],
                template: PageTemplate::ImageService,
                sortOrder: 100 + $index,
            );

            foreach ($hub['children'] as $childIndex => $child) {
                $this->upsertPage(
                    division: $division,
                    slug: $child['slug'],
                    title: $child['title'],
                    template: PageTemplate::ImageSubService,
                    parentId: $parent->id,
                    sortOrder: 110 + ($index * 10) + $childIndex,
                    withPricingStub: true,
                );
            }
        }
    }

    private function seedVideoMenuPages(Division $division): void
    {
        $groups = [
            'Video Editing Services' => [
                ['slug' => 'e-commerce-video-editing-services', 'title' => 'E-Commerce Video Editing Services'],
                ['slug' => 'video-background-removal-services', 'title' => 'Video Background Removal Services'],
                ['slug' => 'video-object-removal-services', 'title' => 'Video Object Removal Services'],
                ['slug' => 'rotoscoping-services', 'title' => 'Rotoscoping Services'],
                ['slug' => 'subtitling-services', 'title' => 'Subtitling Services'],
                ['slug' => 'video-ad-creation-service', 'title' => 'Video Ad Creation Service'],
                ['slug' => 'vlog-editing-services', 'title' => 'Vlog Editing Services'],
                ['slug' => 'video-masking', 'title' => 'Video Masking'],
            ],
            'Video Post Production Services' => [
                ['slug' => 'video-color-grading-services', 'title' => 'Video Color Grading Services'],
                ['slug' => 'drone-video-editing-services', 'title' => 'Drone Video Editing Services'],
                ['slug' => 'wedding-video-editing-services', 'title' => 'Wedding Video Editing Services'],
                ['slug' => 'music-video-editing-services', 'title' => 'Music Video Editing Services'],
                ['slug' => 'corporate-video-editing-services', 'title' => 'Corporate Video Editing Services'],
                ['slug' => 'explanatory-video', 'title' => 'Explanatory Video'],
            ],
            'Audio Editing' => [
                ['slug' => 'audio-enhancement-services', 'title' => 'Audio Enhancement Services'],
                ['slug' => 'audio-mixing-services', 'title' => 'Audio Mixing Services'],
                ['slug' => 'audio-noise-reduction-services', 'title' => 'Audio Noise Reduction Services'],
                ['slug' => 'dialogue-editing', 'title' => 'Dialogue Editing'],
                ['slug' => 'artificial-voice-over-editing-service', 'title' => 'Artificial Voice Over Editing Service'],
                ['slug' => 'podcast-audio-editing', 'title' => 'Podcast Audio Editing'],
                ['slug' => 'voice-over-editing', 'title' => 'Voice Over Editing'],
            ],
        ];

        $sort = 200;
        foreach ($groups as $pages) {
            foreach ($pages as $page) {
                $this->upsertPage(
                    division: $division,
                    slug: $page['slug'],
                    title: $page['title'],
                    template: PageTemplate::Service,
                    sortOrder: $sort++,
                    withPricingStub: true,
                );
            }
        }

        $this->upsertPage($division, 'video-payment', 'Payment', PageTemplate::Content, 280);
        $this->upsertPage($division, 'video-upload-files', 'Upload Files', PageTemplate::Content, 290);
    }

    private function seedItMenuPages(Division $division): void
    {
        foreach ([
            ['slug' => 'it-web-development', 'title' => 'Web Development'],
            ['slug' => 'it-mobile-apps', 'title' => 'Mobile Apps'],
            ['slug' => 'it-cloud-and-hosting', 'title' => 'Cloud and Hosting'],
            ['slug' => 'it-support', 'title' => 'IT Support'],
        ] as $index => $page) {
            $this->upsertPage(
                division: $division,
                slug: $page['slug'],
                title: $page['title'],
                template: PageTemplate::Service,
                sortOrder: 300 + $index,
            );
        }
    }

    private function seedSharedContentPages(Division $division, string $prefix): void
    {
        $this->upsertPage($division, $prefix.'glossary', 'Glossary', PageTemplate::Content, 50);
        $this->upsertPage($division, $prefix.'faq', 'FAQ', PageTemplate::Content, 55);

        if ($prefix === '') {
            $this->upsertPage($division, 'payment', 'Payment', PageTemplate::Content, 25);
            $this->upsertPage($division, 'upload-files', 'Upload Files', PageTemplate::Content, 26);
        }
    }

    private function seedOfferPages(?Division $division): void
    {
        if ($division === null) {
            return;
        }

        foreach ([
            ['slug' => 'first-order-free', 'title' => 'First Order Free'],
            ['slug' => 'comeback-campaign', 'title' => 'Comeback Campaign'],
            ['slug' => 'get-up-to-40-off', 'title' => 'Get Up to 40% Off'],
            ['slug' => 'christmas-photo-editing', 'title' => 'Christmas Photo Editing'],
        ] as $index => $offer) {
            $this->upsertPage(
                division: $division,
                slug: $offer['slug'],
                title: $offer['title'],
                template: PageTemplate::Content,
                sortOrder: 400 + $index,
            );
        }
    }

    private function upsertPage(
        Division $division,
        string $slug,
        string $title,
        PageTemplate $template,
        int $sortOrder,
        ?int $parentId = null,
        bool $withPricingStub = false,
    ): Page {
        $existing = Page::query()->where('slug', $slug)->first();
        $blocks = $existing?->blocks;
        if ($blocks === null || $blocks === []) {
            $blocks = $this->placeholderBlocks($title);
        }

        $page = Page::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'division_id' => $division->id,
                'parent_id' => $parentId,
                'title' => $title,
                'template' => $template,
                'is_home' => false,
                'blocks' => $blocks,
                'excerpt' => '[Replace in admin]',
                'meta_title' => $title,
                'status' => PageStatus::Published,
                'published_at' => $existing?->published_at ?? now(),
                'show_in_menu' => true,
                'sort_order' => $sortOrder,
            ],
        );

        if ($withPricingStub && $page->pricingPlan === null && in_array($template, [PageTemplate::ImageService, PageTemplate::ImageSubService, PageTemplate::Service], true)) {
            $plan = PricingPlan::query()->updateOrCreate(
                ['page_id' => $page->id],
                [
                    'division_id' => $division->id,
                    'title_override' => $title,
                    'header_color' => null,
                    'media_type' => PricingMediaType::BeforeAfter,
                    'button_mode' => PricingButtonMode::FreeTrialAndQuote,
                    'starts_from_mode' => PricingStartsFromMode::Manual,
                    'starts_from' => '0.49',
                    'unit_label' => 'per image',
                    'daily_capacity' => null,
                    'capacity_label' => null,
                    'discount_percent' => null,
                    'is_featured' => false,
                    'is_active' => true,
                    'display_style' => PricingDisplayStyle::List,
                    'factors' => null,
                    'factors_note' => null,
                ],
            );

            if (PricingItem::query()->where('pricing_plan_id', $plan->id)->count() === 0) {
                PricingItem::query()->create([
                    'pricing_plan_id' => $plan->id,
                    'label' => 'Standard',
                    'price' => '0.49',
                    'note' => '[Replace in admin]',
                    'is_highlighted' => true,
                    'page_id' => null,
                    'sort_order' => 0,
                ]);
            }
        }

        return $page;
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function placeholderBlocks(string $title): array
    {
        $section = static fn (array $data): array => array_merge([
            'background' => 'white',
            'custom_background_color' => null,
            'spacing' => 'normal',
            'hidden' => false,
        ], $data);

        return [
            ['type' => 'hero', 'data' => $section([
                'heading' => '[Replace in admin] '.$title,
                'subheading' => '[Replace in admin]',
                'buttons' => [],
                'stats' => [],
                'background_type' => 'color',
                'background_image' => null,
                'background_video' => null,
                'poster_image' => null,
                'overlay' => false,
                'overlay_opacity' => 0,
            ])],
            ['type' => 'rich_text', 'data' => $section([
                'content' => '<p>[Replace in admin] '.$title.' introduction.</p>',
            ])],
            ['type' => 'steps', 'data' => $section([
                'section_title' => '[Replace in admin] How it works',
                'steps' => [
                    ['title' => '[Replace in admin]', 'text' => '[Replace in admin]'],
                    ['title' => '[Replace in admin]', 'text' => '[Replace in admin]'],
                    ['title' => '[Replace in admin]', 'text' => '[Replace in admin]'],
                ],
            ])],
            ['type' => 'faq', 'data' => $section([
                'section_title' => '[Replace in admin] FAQ',
                'items' => [
                    ['question' => '[Replace in admin]', 'answer' => '[Replace in admin]'],
                ],
            ])],
            ['type' => 'cta_banner', 'data' => $section([
                'heading' => '[Replace in admin]',
                'subheading' => '[Replace in admin]',
                'button_label' => '[Replace in admin]',
                'button_url' => '/',
                'secondary_button_label' => '',
                'secondary_button_url' => '',
                'background' => 'brand_dark',
            ])],
        ];
    }
}
