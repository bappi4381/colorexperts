<?php

namespace App\Console\Commands;

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PostStatus;
use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Enums\PricingNodeType;
use App\Enums\PricingStartsFromMode;
use App\Models\Client;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\Testimonial;
use Database\Seeders\MenuSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('demo:seed')]
#[Description('Seed demo pages, menus, and library content loosely modeled on colorexpertsbd.com')]
class DemoSeedCommand extends Command
{
    public function handle(): int
    {
        (new MenuSeeder)->run();

        $this->wipeDemoPages();

        $image = Division::image();
        $video = Division::video();
        $it = Division::it();

        if (! $image || ! $video || ! $it) {
            $this->error('Fixed divisions are missing. Run DivisionSeeder first.');

            return self::FAILURE;
        }

        $this->seedTestimonials($image);
        $this->seedClients();
        $this->seedPosts($image);

        $clipping = $this->demoPage($image, 'demo-clipping-path', 'Clipping Path Services', [
            $this->hero('Clipping Path Services', 'Clean cutouts for catalogs'),
            $this->richText('<p>Clipping path service demo page.</p>'),
            [
                'type' => 'pricing_cards',
                'data' => $this->sectionData([
                    'section_title' => 'Pricing',
                    'source' => 'this_page',
                    'pricing_plan_ids' => [],
                ]),
            ],
        ]);

        $retouching = $this->demoPage($image, 'demo-photo-retouching', 'Photo Retouching', [
            $this->richText('<p>Photo retouching demo page.</p>'),
        ]);

        $jewelry = $this->demoPage($image, 'demo-jewelry-retouching', 'Jewelry Retouching', [
            $this->richText('<p>Jewelry retouching demo page.</p>'),
        ]);

        $ghost = $this->demoPage($image, 'demo-ghost-mannequin', 'Ghost Mannequin', [
            $this->richText('<p>Ghost mannequin demo page.</p>'),
        ]);

        $aboutImage = $this->demoPage($image, 'demo-about-image', 'About Image', [
            $this->richText('<p>About the Image division.</p>'),
        ]);

        $pricingPlanPage = $this->demoPage(
            $image,
            'pricing-plan',
            'Pricing Plan',
            [],
            PageTemplate::Pricing,
            'Professional photo editing and retouching prices — starts from 25¢ per image.',
        );

        $pricingPlans = $this->seedPricing($image, [
            'Clipping Path Services' => $clipping,
            'Photo Retouching' => $retouching,
            'Jewelry Retouching' => $jewelry,
            'Ghost Mannequin' => $ghost,
        ]);

        $imageHome = $this->ensureHome($image, 'Home', $this->imageHomeBlocks($pricingPlans));

        $this->seedMenu($image, [
            [
                'type' => MenuItemType::Page,
                'page' => $imageHome,
                'title' => 'Home',
            ],
            [
                'type' => MenuItemType::Label,
                'title' => 'Image editing',
                'is_mega' => true,
                'children' => [
                    ['type' => MenuItemType::Page, 'page' => $clipping],
                    ['type' => MenuItemType::Page, 'page' => $retouching],
                    ['type' => MenuItemType::Page, 'page' => $jewelry],
                    ['type' => MenuItemType::Page, 'page' => $ghost],
                ],
            ],
            [
                'type' => MenuItemType::Page,
                'page' => $pricingPlanPage,
            ],
            [
                'type' => MenuItemType::Page,
                'page' => $aboutImage,
            ],
        ]);

        $videoHome = $this->ensureHome($video, 'Video home', [
            $this->hero('Video production', 'Color Experts Video division'),
            $this->richText('<p>Demo home content for the Video division.</p>'),
        ]);

        $editing = $this->demoPage($video, 'demo-video-editing', 'Video editing', [
            $this->richText('<p>Video editing demo page.</p>'),
        ]);

        $animation = $this->demoPage($video, 'demo-animation', 'Animation', [
            $this->richText('<p>Animation demo page.</p>'),
        ]);

        $vfx = $this->demoPage($video, 'demo-vfx', 'VFX', [
            $this->richText('<p>VFX demo page.</p>'),
        ]);

        $this->seedMenu($video, [
            [
                'type' => MenuItemType::Page,
                'page' => $videoHome,
                'title' => 'Home',
            ],
            [
                'type' => MenuItemType::Label,
                'title' => 'Video production',
                'children' => [
                    ['type' => MenuItemType::Page, 'page' => $editing],
                    ['type' => MenuItemType::Page, 'page' => $animation],
                    ['type' => MenuItemType::Page, 'page' => $vfx],
                ],
            ],
        ]);

        $itHome = $this->ensureHome($it, 'IT home', [
            $this->hero('IT solutions', 'Color Experts IT division'),
            $this->richText('<p>Demo home content for the IT division.</p>'),
        ]);

        $web = $this->demoPage($it, 'demo-web-development', 'Web development', [
            $this->richText('<p>Web development placeholder.</p>'),
        ]);

        $software = $this->demoPage($it, 'demo-software', 'Software', [
            $this->richText('<p>Software placeholder.</p>'),
        ]);

        $this->seedMenu($it, [
            [
                'type' => MenuItemType::Page,
                'page' => $itHome,
                'title' => 'Home',
            ],
            [
                'type' => MenuItemType::Label,
                'title' => 'IT services',
                'children' => [
                    ['type' => MenuItemType::Page, 'page' => $web],
                    ['type' => MenuItemType::Page, 'page' => $software],
                    [
                        'type' => MenuItemType::Link,
                        'title' => 'Contact',
                        'url' => '/demo-web-development',
                    ],
                ],
            ],
        ]);

        $this->info('Demo pages, menus, and library content seeded.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, Page>  $knownPages
     * @return list<PricingPlan>
     */
    private function seedPricing(Division $image, array $knownPages = []): array
    {
        PricingNode::query()->where('division_id', $image->id)->delete();
        PricingPlan::query()->where('division_id', $image->id)->delete();

        $definitions = [
            ['title' => 'Clipping Path Services', 'slug' => 'demo-clipping-path', 'group' => 'Image editing', 'unit' => 'per image', 'capacity' => '5000', 'capacity_label' => 'images/day', 'discount' => 40, 'items' => [
                ['label' => 'Simple', 'price' => '0.49'],
                ['label' => 'Medium', 'price' => '1.25'],
                ['label' => 'Complex', 'price' => '2.50'],
            ]],
            ['title' => 'Shadow Creation', 'slug' => 'demo-shadow-creation', 'group' => 'More services', 'unit' => 'per image', 'capacity' => '5000', 'capacity_label' => 'images/day', 'discount' => 40, 'items' => [
                ['label' => 'Drop shadow', 'price' => '0.25'],
                ['label' => 'Reflection', 'price' => '0.49'],
                ['label' => 'Custom shadow', 'price' => '0.99'],
            ]],
            ['title' => 'Ghost Mannequin', 'slug' => 'demo-ghost-mannequin', 'group' => 'Image editing', 'unit' => 'per image', 'capacity' => '2000', 'capacity_label' => 'images/day', 'discount' => 30, 'items' => [
                ['label' => 'Neck joint', 'price' => '1.49'],
                ['label' => 'Symmetry fix', 'price' => '1.99'],
                ['label' => 'Full apparel set', 'price' => '2.99'],
            ]],
            ['title' => 'Color Correction', 'slug' => 'demo-color-correction', 'group' => 'More services', 'unit' => 'per image', 'capacity' => '5000', 'capacity_label' => 'images/day', 'discount' => 40, 'items' => [
                ['label' => 'Basic', 'price' => '0.49'],
                ['label' => 'Advanced', 'price' => '0.99'],
                ['label' => 'Premium', 'price' => '1.99'],
            ]],
            ['title' => 'Vector Conversion', 'slug' => 'demo-vector-conversion', 'group' => 'More services', 'unit' => 'per image', 'capacity' => '500', 'capacity_label' => 'images/day', 'discount' => 20, 'items' => [
                ['label' => 'Logo vector', 'price' => '3.49'],
                ['label' => 'Complex vector', 'price' => '6.99'],
                ['label' => 'Illustration rebuild', 'price' => '12.99'],
            ]],
            ['title' => 'Photo Retouching', 'slug' => 'demo-photo-retouching', 'group' => 'Image editing', 'unit' => 'per image', 'capacity' => '3000', 'capacity_label' => 'images/day', 'discount' => 35, 'items' => [
                ['label' => 'Basic retouch', 'price' => '0.49'],
                ['label' => 'Product polish', 'price' => '1.49'],
                ['label' => 'High-end retouch', 'price' => '2.99'],
            ]],
            ['title' => 'Photo Restoration', 'slug' => 'demo-photo-restoration', 'group' => 'More services', 'unit' => 'per image', 'capacity' => '200', 'capacity_label' => 'images/day', 'discount' => 15, 'items' => [
                ['label' => 'Standard restore', 'price' => '4.49'],
                ['label' => 'Heavy damage', 'price' => '9.99'],
                ['label' => 'Archive grade', 'price' => '14.99'],
            ]],
            ['title' => 'Image Masking', 'slug' => 'demo-image-masking', 'group' => 'More services', 'unit' => 'per image', 'capacity' => '4000', 'capacity_label' => 'images/day', 'discount' => 40, 'items' => [
                ['label' => 'Hair masking', 'price' => '1.50'],
                ['label' => 'Fur masking', 'price' => '2.50'],
                ['label' => 'Layered mask pack', 'price' => '3.50'],
            ]],
            ['title' => 'Wacom Editing', 'slug' => 'demo-wacom-editing', 'group' => 'More services', 'unit' => 'per image', 'capacity' => '800', 'capacity_label' => 'images/day', 'discount' => 25, 'items' => [
                ['label' => 'Hand drawing', 'price' => '2.15'],
                ['label' => 'Detailed drawing', 'price' => '4.50'],
                ['label' => 'Hero asset', 'price' => '7.50'],
            ]],
            ['title' => 'Video Editing', 'slug' => 'demo-video-editing-pricing', 'group' => 'Video & 3D', 'unit' => 'per hour', 'capacity' => '40', 'capacity_label' => 'hours/day', 'discount' => 20, 'items' => [
                ['label' => 'Basic edit', 'price' => '14.99'],
                ['label' => 'Advanced edit', 'price' => '24.99'],
                ['label' => 'Campaign edit', 'price' => '39.99'],
            ]],
            ['title' => 'Video and 3D', 'slug' => 'demo-video-and-3d', 'group' => 'Video & 3D', 'unit' => 'per hour', 'capacity' => '24', 'capacity_label' => 'hours/day', 'discount' => 15, 'items' => [
                ['label' => '3D animation', 'price' => '14.99'],
                ['label' => 'Product 3D', 'price' => '29.99'],
                ['label' => 'Full scene', 'price' => '49.99'],
            ]],
            ['title' => 'Jewelry Retouching', 'slug' => 'demo-jewelry-retouching', 'group' => 'Image editing', 'unit' => 'per image', 'capacity' => '1500', 'capacity_label' => 'images/day', 'discount' => 30, 'items' => [
                ['label' => 'Basic jewelry', 'price' => '0.99'],
                ['label' => 'Luxury jewelry', 'price' => '2.49'],
                ['label' => 'Campaign set', 'price' => '4.99'],
            ]],
        ];

        $plansByTitle = [];
        $groupOrder = ['Image editing', 'More services', 'Video & 3D'];
        $plansByGroup = [];

        foreach ($definitions as $definition) {
            $page = $knownPages[$definition['title']]
                ?? $this->demoPage(
                    $image,
                    $definition['slug'],
                    $definition['title'],
                    [$this->richText('<p>'.$definition['title'].' service page.</p>')],
                );

            $plan = PricingPlan::query()->updateOrCreate(
                ['page_id' => $page->id],
                [
                    'division_id' => $image->id,
                    'title_override' => $definition['title'],
                    'header_color' => '#3DA2D8',
                    'media_type' => PricingMediaType::BeforeAfter,
                    'button_mode' => PricingButtonMode::FreeTrialAndQuote,
                    'starts_from_mode' => PricingStartsFromMode::Auto,
                    'starts_from' => null,
                    'unit_label' => $definition['unit'],
                    'daily_capacity' => $definition['capacity'],
                    'capacity_label' => $definition['capacity_label'],
                    'discount_percent' => $definition['discount'],
                    'is_featured' => $definition['title'] === 'Clipping Path Services',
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
                    'is_highlighted' => $itemIndex === 1,
                    'page_id' => null,
                    'sort_order' => $itemIndex,
                ]);
            }

            $plansByTitle[$definition['title']] = $plan;
            $plansByGroup[$definition['group']][] = $plan;
        }

        $sort = 0;

        foreach ($groupOrder as $groupTitle) {
            $groupNode = PricingNode::query()->create([
                'division_id' => $image->id,
                'parent_id' => null,
                'type' => PricingNodeType::Group,
                'plan_id' => null,
                'title' => $groupTitle,
                'sort_order' => $sort++,
                'is_active' => true,
            ]);

            foreach ($plansByGroup[$groupTitle] ?? [] as $planIndex => $plan) {
                PricingNode::query()->create([
                    'division_id' => $image->id,
                    'parent_id' => $groupNode->id,
                    'type' => PricingNodeType::Plan,
                    'plan_id' => $plan->id,
                    'title' => null,
                    'sort_order' => $planIndex,
                    'is_active' => true,
                ]);
            }
        }

        return array_values($plansByTitle);
    }

    private function seedTestimonials(Division $image): void
    {
        $quotes = [
            ['name' => 'Sarah Mitchell', 'role' => 'Creative Director, BrightCart', 'country' => 'USA', 'text' => 'Color Experts delivers clean cutouts and consistent color every time. Our catalog turnaround improved dramatically.'],
            ['name' => 'James Okonkwo', 'role' => 'E-commerce Manager, UrbanWear', 'country' => 'UK', 'text' => 'Ghost mannequin and retouching quality is excellent. Communication is clear and deadlines are reliable.'],
            ['name' => 'Amelia Rossi', 'role' => 'Studio Owner, Rossi Photo', 'country' => 'Italy', 'text' => 'We trust them with jewelry and fashion work. Detail handling on reflective surfaces is outstanding.'],
            ['name' => 'Daniel Chen', 'role' => 'Marketing Lead, HomeNest', 'country' => 'Canada', 'text' => 'Pricing is transparent and the team scales with seasonal volume without quality drops.'],
            ['name' => 'Priya Sharma', 'role' => 'Founder, ShineJewels', 'country' => 'India', 'text' => 'Jewelry retouching looks natural and premium. Our product pages convert better since switching.'],
        ];

        foreach (array_values($quotes) as $index => $quote) {
            Testimonial::query()->updateOrCreate(
                ['name' => $quote['name'], 'division_id' => $image->id],
                [
                    'role' => $quote['role'],
                    'country' => $quote['country'],
                    'text' => $quote['text'],
                    'rating' => 5,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedClients(): void
    {
        $names = [
            'BrightCart',
            'UrbanWear',
            'Rossi Photo',
            'HomeNest',
            'ShineJewels',
            'Nordic Home',
            'Lumen Studio',
            'Atlas Retail',
            'PixelForge',
            'Velvet Lane',
            'Orbit Brands',
            'Harbor Goods',
        ];

        foreach (array_values($names) as $index => $name) {
            Client::query()->updateOrCreate(
                ['name' => $name, 'division_id' => null],
                [
                    'url' => null,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedPosts(Division $image): void
    {
        $tips = PostCategory::query()->updateOrCreate(
            ['slug' => 'editing-tips'],
            ['name' => 'Editing Tips'],
        );

        $news = PostCategory::query()->updateOrCreate(
            ['slug' => 'company-news'],
            ['name' => 'Company News'],
        );

        $posts = [
            ['title' => 'How clipping paths improve product photos', 'category' => $tips],
            ['title' => 'Ghost mannequin tips for apparel brands', 'category' => $tips],
            ['title' => 'Color correction checklist for catalogs', 'category' => $tips],
            ['title' => 'Why jewelry needs specialist retouching', 'category' => $tips],
            ['title' => 'Color Experts expands overnight capacity', 'category' => $news],
            ['title' => 'New video editing packages announced', 'category' => $news],
        ];

        foreach (array_values($posts) as $index => $post) {
            $slug = Str::slug($post['title']);

            Post::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $post['title'],
                    'excerpt' => 'Demo article excerpt for '.$post['title'].'.',
                    'content' => '<p>Demo content for '.$post['title'].'.</p>',
                    'category_id' => $post['category']->id,
                    'status' => PostStatus::Published,
                    'published_at' => now()->subDays(count($posts) - $index),
                    'division_id' => $image->id,
                ],
            );
        }
    }

    /**
     * @param  list<PricingPlan>  $pricingPlans
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function imageHomeBlocks(array $pricingPlans): array
    {
        $planIds = collect($pricingPlans)->pluck('id')->values()->all();

        return [
            [
                'type' => 'hero',
                'data' => $this->sectionData([
                    'heading' => 'Professional Photo Editing and Retouching Services',
                    'subheading' => 'Trusted post-production for brands, studios, and e-commerce teams worldwide.',
                    'buttons' => [
                        ['label' => 'Get started with quote', 'url' => '/quote'],
                    ],
                    'background_type' => 'video',
                    'background_image' => null,
                    'background_video' => null,
                    'poster_image' => null,
                    'overlay' => true,
                    'overlay_opacity' => 40,
                ]),
            ],
            [
                'type' => 'stats',
                'data' => $this->sectionData([
                    'section_title' => 'Why choose us',
                    'items' => [
                        ['big_text' => '30+', 'small_text' => 'Years of experience'],
                        ['big_text' => 'BBB', 'small_text' => 'Accredited'],
                        ['big_text' => '250+', 'small_text' => 'Creative designers'],
                        ['big_text' => '24/7', 'small_text' => 'Support'],
                    ],
                    'cta_label' => 'Get your first trial',
                    'cta_url' => '/free-trial',
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'services_grid',
                'data' => $this->sectionData([
                    'section_title' => 'Our services',
                    'cards' => [
                        ['mode' => 'manual', 'title' => 'Clipping Path', 'link' => '/demo-clipping-path'],
                        ['mode' => 'manual', 'title' => 'Image Masking', 'link' => '/demo-clipping-path'],
                        ['mode' => 'manual', 'title' => 'Photo Retouching', 'link' => '/demo-photo-retouching'],
                        ['mode' => 'manual', 'title' => 'Ghost Mannequin', 'link' => '/demo-ghost-mannequin'],
                    ],
                    'more_label' => 'Check for more services',
                    'more_url' => '/demo-clipping-path',
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'cta_banner',
                'data' => $this->sectionData([
                    'heading' => 'E-Commerce Product Photo Editing',
                    'subheading' => 'Are you a vendor or seller on marketplaces like Amazon, eBay, AliExpress, Etsy, or Flipkart? Get catalog-ready product photos.',
                    'button_label' => 'View details',
                    'button_url' => '/demo-clipping-path',
                    'background_image' => null,
                    'text_color' => 'light',
                    'background' => 'brand_dark',
                ]),
            ],
            [
                'type' => 'feature_showcase',
                'data' => $this->sectionData([
                    'heading' => 'Featured photo editing',
                    'intro_text' => 'Before and after samples from our image editing team.',
                    'buttons' => [
                        ['label' => 'Get quick quote', 'url' => '/quote'],
                        ['label' => 'Start free trial', 'url' => '/free-trial'],
                    ],
                    'items' => [
                        [
                            'title' => 'Shoe Photo Editing',
                            'description' => 'Background removal, color correction, exposure adjustment, and shadow creation for footwear catalogs.',
                            'link' => '/demo-photo-retouching',
                        ],
                        [
                            'title' => 'Apparel / Clothing Photo Editing',
                            'description' => 'Color correction, wrinkle cleanup, and background removal for apparel stores.',
                            'link' => '/demo-ghost-mannequin',
                        ],
                        [
                            'title' => 'Cosmetics Photo Editing',
                            'description' => 'Clean product shots with accurate color, exposure fixes, and stain removal for beauty brands.',
                            'link' => '/demo-jewelry-retouching',
                        ],
                    ],
                ]),
            ],
            [
                'type' => 'pricing_cards',
                'data' => $this->sectionData([
                    'section_title' => 'Prices for photo editing services',
                    'intro_text' => 'Affordable starts-from rates with room for bulk volume.',
                    'source' => 'picked',
                    'pricing_plan_ids' => $planIds,
                    'max_count' => 12,
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'steps',
                'data' => $this->sectionData([
                    'section_title' => 'Working process',
                    'intro_text' => 'A simple workflow from quote to delivery.',
                    'items' => [
                        ['title' => 'Get price quote', 'text' => 'Share your requirements and receive a clear estimate.'],
                        ['title' => 'Upload your files', 'text' => 'Send images securely with notes for our editors.'],
                        ['title' => 'Download edited files', 'text' => 'Review results and download finished assets.'],
                    ],
                ]),
            ],
            [
                'type' => 'cta_banner',
                'data' => $this->sectionData([
                    'heading' => 'Get your first trial',
                    'subheading' => 'Do not believe commercial claims. You be the judge.',
                    'button_label' => 'Get your first trial',
                    'button_url' => '/free-trial',
                    'background_image' => null,
                    'text_color' => 'light',
                    'background' => 'brand_dark',
                ]),
            ],
            [
                'type' => 'testimonials',
                'data' => $this->sectionData([
                    'section_title' => 'Testimonials',
                    'subtext' => 'Feedback from brands and studios we support.',
                    'display_style' => 'carousel',
                    'source' => 'all',
                    'testimonial_ids' => [],
                    'max_count' => 5,
                    'background' => 'light_gray',
                ]),
            ],
            [
                'type' => 'clients_logos',
                'data' => $this->sectionData([
                    'section_title' => 'Renowned clients',
                    'subtext' => 'A selection of brands we work with.',
                    'source' => 'collection',
                    'division_filter' => null,
                    'max_count' => 12,
                ]),
            ],
            [
                'type' => 'latest_posts',
                'data' => $this->sectionData([
                    'section_title' => 'Latest blog update',
                    'subtext' => 'Tips and updates from the Color Experts team.',
                    'count' => 6,
                    'category_id' => null,
                    'background' => 'light_gray',
                ]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sectionData(array $data): array
    {
        return array_merge([
            'background' => 'white',
            'custom_background_color' => null,
            'spacing' => 'normal',
            'hidden' => false,
        ], $data);
    }

    private function wipeDemoPages(): void
    {
        $demoPages = Page::withTrashed()->where('slug', 'like', 'demo-%')->get();

        if ($demoPages->isEmpty()) {
            return;
        }

        $ids = $demoPages->pluck('id');

        MenuItem::query()->whereIn('page_id', $ids)->delete();
        Page::withTrashed()->whereIn('id', $ids)->forceDelete();
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function ensureHome(Division $division, string $title, array $blocks): Page
    {
        return Page::query()->updateOrCreate(
            [
                'division_id' => $division->id,
                'is_home' => true,
            ],
            [
                'title' => $title,
                'template' => PageTemplate::Home,
                'blocks' => $blocks,
                'status' => PageStatus::Published,
                'published_at' => now(),
                'show_in_menu' => false,
                'sort_order' => 0,
            ],
        )->fresh();
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function demoPage(
        Division $division,
        string $slug,
        string $title,
        array $blocks,
        PageTemplate $template = PageTemplate::Standard,
        ?string $excerpt = null,
    ): Page {
        return Page::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'division_id' => $division->id,
                'title' => $title,
                'template' => $template,
                'is_home' => false,
                'blocks' => $blocks,
                'excerpt' => $excerpt,
                'status' => PageStatus::Published,
                'published_at' => now(),
                'show_in_menu' => true,
                'sort_order' => 0,
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $tree
     */
    private function seedMenu(Division $division, array $tree): void
    {
        $menu = Menu::query()->firstOrCreate(
            [
                'division_id' => $division->id,
                'location' => MenuLocation::Main->value,
            ],
            [
                'name' => $division->name.' Main',
                'is_active' => true,
            ],
        );

        DB::transaction(function () use ($menu, $tree): void {
            MenuItem::query()->where('menu_id', $menu->id)->delete();
            $this->createItems($menu, $tree, null);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     */
    private function createItems(Menu $menu, array $nodes, ?int $parentId): void
    {
        foreach (array_values($nodes) as $index => $node) {
            $type = $node['type'] instanceof MenuItemType ? $node['type'] : MenuItemType::from($node['type']);
            /** @var Page|null $page */
            $page = $node['page'] ?? null;

            $item = MenuItem::query()->create([
                'menu_id' => $menu->id,
                'parent_id' => $parentId,
                'type' => $type,
                'page_id' => $type === MenuItemType::Page ? $page?->id : null,
                'title' => $node['title'] ?? ($type === MenuItemType::Page ? null : null),
                'url' => $type === MenuItemType::Link ? ($node['url'] ?? null) : null,
                'icon' => $node['icon'] ?? null,
                'badge' => $node['badge'] ?? null,
                'target' => $node['target'] ?? '_self',
                'is_mega' => (bool) ($node['is_mega'] ?? false),
                'is_active' => true,
                'sort_order' => $index,
            ]);

            $children = $node['children'] ?? [];

            if ($children !== []) {
                $this->createItems($menu, $children, $item->id);
            }
        }
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function hero(string $heading, string $subheading): array
    {
        return [
            'type' => 'hero',
            'data' => $this->sectionData([
                'heading' => $heading,
                'subheading' => $subheading,
                'buttons' => [],
                'background_type' => 'image',
                'background_image' => null,
                'background_video' => null,
                'poster_image' => null,
                'overlay' => true,
                'overlay_opacity' => 40,
            ]),
        ];
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function richText(string $content): array
    {
        return [
            'type' => 'rich_text',
            'data' => $this->sectionData([
                'content' => $content,
            ]),
        ];
    }
}
