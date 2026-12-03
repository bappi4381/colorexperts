<?php

namespace Database\Seeders;

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PageSeeder::class,
            PricingSeeder::class,
            MenuPagesSeeder::class,
        ]);

        DivisionSeeder::syncPricingPages();

        $scopes = [
            null,
            ...Division::query()->orderBy('sort_order')->get()->all(),
        ];

        foreach ($scopes as $division) {
            $label = $division instanceof Division ? $division->name : 'Shared';

            foreach (MenuLocation::cases() as $location) {
                Menu::query()->updateOrCreate(
                    [
                        'division_id' => $division?->id,
                        'location' => $location->value,
                    ],
                    [
                        'name' => sprintf('%s %s', $label, $location->name),
                        'is_active' => true,
                    ],
                );
            }

            if ($division instanceof Division) {
                $this->seedDivisionMenus($division);
            }
        }

        app(MenuService::class)->forgetAll();
    }

    private function seedDivisionMenus(Division $division): void
    {
        $main = Menu::query()
            ->where('division_id', $division->id)
            ->where('location', MenuLocation::Main->value)
            ->first();

        $footer = Menu::query()
            ->where('division_id', $division->id)
            ->where('location', MenuLocation::Footer->value)
            ->first();

        $topbar = Menu::query()
            ->where('division_id', $division->id)
            ->where('location', MenuLocation::Topbar->value)
            ->first();

        if ($main) {
            $this->replaceMenuTree($main, $this->mainTreeFor($division));
        }

        if ($footer) {
            $this->replaceMenuTree($footer, $this->footerTreeFor($division));
        }

        if ($topbar) {
            $this->replaceMenuTree($topbar, $this->topbarTreeFor($division));
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mainTreeFor(Division $division): array
    {
        return match ($division->slug) {
            'video' => $this->videoMainTree($division),
            'it' => $this->itMainTree($division),
            default => $this->imageMainTree($division),
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function topbarTreeFor(Division $division): array
    {
        $prefix = match ($division->slug) {
            'video' => 'video-',
            'it' => 'it-',
            default => '',
        };

        if ($division->isIt()) {
            return [
                ['title' => 'Blog', 'url' => $division->blogUrl()],
                ['title' => 'FAQ', 'slug' => $prefix.'faq'],
            ];
        }

        $contactUrl = blank($division->url_prefix)
            ? route('front.contact')
            : route('front.division.contact', ['prefix' => $division->url_prefix]);

        return [
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'Blog', 'url' => $division->blogUrl()],
            ['title' => 'Glossary', 'slug' => $prefix.'glossary'],
            ['title' => 'About Us', 'slug' => $prefix.'about'],
            ['title' => 'Contact Us', 'url' => $contactUrl],
            ['title' => 'FAQ', 'slug' => $prefix.'faq'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function footerTreeFor(Division $division): array
    {
        $prefix = match ($division->slug) {
            'video' => 'video-',
            'it' => 'it-',
            default => '',
        };

        $contactUrl = blank($division->url_prefix)
            ? route('front.contact')
            : route('front.division.contact', ['prefix' => $division->url_prefix]);

        return [
            ['title' => 'About', 'slug' => $prefix.'about'],
            ['title' => 'Blog', 'url' => $division->blogUrl()],
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'Career', 'slug' => $prefix.'career'],
            ['title' => 'Contact', 'url' => $contactUrl],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function imageMainTree(Division $division): array
    {
        $video = Division::video();

        return [
            ['title' => 'Home', 'url' => $division->homeUrl()],
            [
                'title' => 'Image Editing',
                'type' => MenuItemType::Mega,
                'children' => [
                    $this->group('Remove Background From Images', 'remove-background-from-images', [
                        ['title' => 'Clipping Path Service', 'slug' => 'clipping-path-service', 'show_price' => true],
                        ['title' => 'Ghost Mannequin Effect', 'slug' => 'ghost-mannequin-effects-photoshop', 'show_price' => true],
                        ['title' => 'Photoshop Image Masking', 'slug' => 'photoshop-masking-services', 'show_price' => true],
                        ['title' => 'Photoshop Shadow Service', 'slug' => 'photoshop-shadow-creation', 'show_price' => true],
                    ]),
                    $this->group('Professional Photo Retouching', 'professional-photo-retouching', [
                        ['title' => 'Photo Restoration Service', 'slug' => 'photo-restoration-service', 'show_price' => true],
                        ['title' => 'Photoshop Color Correction', 'slug' => 'photoshop-color-correction', 'show_price' => true],
                        ['title' => 'High End Photo Retouching', 'slug' => 'high-end-photo-retouching', 'show_price' => true],
                        ['title' => 'Image Blending Service', 'slug' => 'image-blending-service', 'show_price' => true],
                    ]),
                    $this->group('Photography Post Production', 'photography-post-production', [
                        ['title' => 'Product Photo Editing', 'slug' => 'product-photo-editing', 'show_price' => true],
                        ['title' => 'Fashion Photo Retouching', 'slug' => 'fashion-photo-retouching', 'show_price' => true],
                        ['title' => 'Wedding Photo Retouching', 'slug' => 'wedding-photo-retouching', 'show_price' => true],
                        ['title' => 'Real Estate Photo Editing', 'slug' => 'real-estate-photo-editing', 'show_price' => true],
                    ]),
                    $this->group('Creative Editing Services', 'creative-editing-services', [
                        ['title' => 'Creative Photo Manipulation', 'slug' => 'creative-photo-manipulation', 'show_price' => true],
                        ['title' => '3D Modeling Services', 'slug' => '3d-modeling-services', 'show_price' => true],
                        ['title' => 'Desktop Publishing', 'slug' => 'desktop-publishing', 'show_price' => true],
                        ['title' => 'Video Editing and Post Production Services', 'slug' => 'video-editing-and-post-production-services', 'show_price' => true],
                    ]),
                    $this->group('Vector Illustration & Conversion', 'vector-illustration-conversion', [
                        ['title' => 'Raster to Vector Conversion', 'slug' => 'raster-to-vector-conversion', 'show_price' => true],
                        ['title' => 'Vector Line Drawing & Artwork', 'slug' => 'vector-line-drawing-artwork', 'show_price' => true],
                    ]),
                ],
            ],
            [
                'title' => 'Video Production',
                'type' => MenuItemType::Mega,
                'url' => $video?->homeUrl(),
                'children' => [
                    $this->group('Video Editing Services', null, [
                        ['title' => 'E-Commerce Video Editing Services', 'slug' => 'e-commerce-video-editing-services'],
                        ['title' => 'Video Background Removal Services', 'slug' => 'video-background-removal-services'],
                        ['title' => 'Video Object Removal Services', 'slug' => 'video-object-removal-services'],
                        ['title' => 'Rotoscoping Services', 'slug' => 'rotoscoping-services'],
                        ['title' => 'Subtitling Services', 'slug' => 'subtitling-services'],
                        ['title' => 'Video Ad Creation Service', 'slug' => 'video-ad-creation-service'],
                        ['title' => 'Vlog Editing Services', 'slug' => 'vlog-editing-services'],
                        ['title' => 'Video Masking', 'slug' => 'video-masking'],
                    ]),
                    $this->group('Video Post Production Services', null, [
                        ['title' => 'Video Color Grading Services', 'slug' => 'video-color-grading-services'],
                        ['title' => 'Drone Video Editing Services', 'slug' => 'drone-video-editing-services'],
                        ['title' => 'Wedding Video Editing Services', 'slug' => 'wedding-video-editing-services'],
                        ['title' => 'Music Video Editing Services', 'slug' => 'music-video-editing-services'],
                        ['title' => 'Corporate Video Editing Services', 'slug' => 'corporate-video-editing-services'],
                        ['title' => 'Explanatory Video', 'slug' => 'explanatory-video'],
                    ]),
                    $this->group('Audio Editing', null, [
                        ['title' => 'Audio Enhancement Services', 'slug' => 'audio-enhancement-services'],
                        ['title' => 'Audio Mixing Services', 'slug' => 'audio-mixing-services'],
                        ['title' => 'Audio Noise Reduction Services', 'slug' => 'audio-noise-reduction-services'],
                        ['title' => 'Dialogue Editing', 'slug' => 'dialogue-editing'],
                        ['title' => 'Artificial Voice Over Editing Service', 'slug' => 'artificial-voice-over-editing-service'],
                        ['title' => 'Podcast Audio Editing', 'slug' => 'podcast-audio-editing'],
                        ['title' => 'Voice Over Editing', 'slug' => 'voice-over-editing'],
                    ]),
                ],
            ],
            ['title' => 'IT Services', 'url' => Division::it()?->homeUrl() ?? '/it'],
            ['title' => 'Price', 'slug' => 'pricing-plan'],
            ['title' => 'Payment', 'url' => route('front.payment')],
            [
                'title' => 'Offers',
                'type' => MenuItemType::Group,
                'children' => [
                    ['title' => 'First Order Free', 'slug' => 'first-order-free'],
                    ['title' => 'Comeback Campaign', 'slug' => 'comeback-campaign'],
                    ['title' => 'Get Up to 40% Off', 'slug' => 'get-up-to-40-off'],
                    ['title' => 'Christmas Photo Editing', 'slug' => 'christmas-photo-editing'],
                ],
            ],
            ['title' => 'Upload Files', 'url' => route('front.upload-files'), 'gold' => true],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function videoMainTree(Division $division): array
    {
        return [
            ['title' => 'Home', 'url' => $division->homeUrl()],
            [
                'title' => 'Video Editing',
                'type' => MenuItemType::Group,
                'children' => [
                    ['title' => 'E-Commerce Video Editing Services', 'slug' => 'e-commerce-video-editing-services'],
                    ['title' => 'Video Background Removal Services', 'slug' => 'video-background-removal-services'],
                    ['title' => 'Video Object Removal Services', 'slug' => 'video-object-removal-services'],
                    ['title' => 'Rotoscoping Services', 'slug' => 'rotoscoping-services'],
                    ['title' => 'Subtitling Services', 'slug' => 'subtitling-services'],
                    ['title' => 'Video Ad Creation Service', 'slug' => 'video-ad-creation-service'],
                    ['title' => 'Vlog Editing Services', 'slug' => 'vlog-editing-services'],
                    ['title' => 'Video Masking', 'slug' => 'video-masking'],
                ],
            ],
            [
                'title' => 'Post Production',
                'type' => MenuItemType::Group,
                'children' => [
                    ['title' => 'Video Color Grading Services', 'slug' => 'video-color-grading-services'],
                    ['title' => 'Drone Video Editing Services', 'slug' => 'drone-video-editing-services'],
                    ['title' => 'Wedding Video Editing Services', 'slug' => 'wedding-video-editing-services'],
                    ['title' => 'Music Video Editing Services', 'slug' => 'music-video-editing-services'],
                    ['title' => 'Corporate Video Editing Services', 'slug' => 'corporate-video-editing-services'],
                    ['title' => 'Explanatory Video', 'slug' => 'explanatory-video'],
                ],
            ],
            [
                'title' => 'Audio Editing',
                'type' => MenuItemType::Group,
                'children' => [
                    ['title' => 'Audio Enhancement Services', 'slug' => 'audio-enhancement-services'],
                    ['title' => 'Audio Mixing Services', 'slug' => 'audio-mixing-services'],
                    ['title' => 'Audio Noise Reduction Services', 'slug' => 'audio-noise-reduction-services'],
                    ['title' => 'Dialogue Editing', 'slug' => 'dialogue-editing'],
                    ['title' => 'Artificial Voice Over Editing Service', 'slug' => 'artificial-voice-over-editing-service'],
                    ['title' => 'Podcast Audio Editing', 'slug' => 'podcast-audio-editing'],
                    ['title' => 'Voice Over Editing', 'slug' => 'voice-over-editing'],
                ],
            ],
            ['title' => 'Price', 'slug' => 'video-pricing'],
            ['title' => 'Payment', 'url' => route('front.division.payment', ['prefix' => 'video'])],
            ['title' => 'Upload Files', 'url' => route('front.division.upload-files', ['prefix' => 'video']), 'gold' => true],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function itMainTree(Division $division): array
    {
        return [
            ['title' => 'Home', 'url' => $division->homeUrl()],
            [
                'title' => 'Services',
                'type' => MenuItemType::Group,
                'children' => [
                    ['title' => 'Web Development', 'slug' => 'it-web-development'],
                    ['title' => 'Mobile Apps', 'slug' => 'it-mobile-apps'],
                    ['title' => 'Cloud and Hosting', 'slug' => 'it-cloud-and-hosting'],
                    ['title' => 'IT Support', 'slug' => 'it-support'],
                ],
            ],
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'About Us', 'slug' => 'it-about'],
            ['title' => 'Contact Us', 'url' => route('front.division.contact', ['prefix' => $division->url_prefix])],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private function group(string $title, ?string $hubSlug, array $children): array
    {
        return [
            'title' => $title,
            'type' => MenuItemType::Group,
            'hub_slug' => $hubSlug,
            'children' => $children,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     */
    private function replaceMenuTree(Menu $menu, array $nodes): void
    {
        DB::transaction(function () use ($menu, $nodes): void {
            MenuItem::query()->where('menu_id', $menu->id)->delete();
            $this->createMenuNodes($menu, $nodes, null);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     */
    private function createMenuNodes(Menu $menu, array $nodes, ?int $parentId): void
    {
        foreach (array_values($nodes) as $index => $node) {
            $page = isset($node['slug'])
                ? Page::query()->where('slug', $node['slug'])->first()
                : null;

            if (isset($node['slug']) && $page === null) {
                throw new RuntimeException('MenuSeeder missing page for slug: '.$node['slug']);
            }

            $explicitType = $node['type'] ?? null;
            if ($explicitType instanceof MenuItemType) {
                $type = $explicitType;
            } elseif (is_string($explicitType)) {
                $type = MenuItemType::from($explicitType);
            } elseif ($page) {
                $type = MenuItemType::Page;
            } else {
                $type = MenuItemType::Link;
            }

            $showPrice = $type === MenuItemType::Page && (bool) ($node['show_price'] ?? false);

            $item = MenuItem::query()->create([
                'menu_id' => $menu->id,
                'parent_id' => $parentId,
                'type' => $type,
                'page_id' => $type === MenuItemType::Page ? $page?->id : null,
                'title' => $node['title'] ?? ($page?->title),
                'url' => $this->resolvedNodeUrl($node, $type, $page),
                'target' => '_self',
                'show_from_price_badge' => $showPrice,
                'is_active' => true,
                'sort_order' => $index,
            ]);

            $children = $node['children'] ?? [];
            if ($children !== []) {
                $this->createMenuNodes($menu, $children, $item->id);
            }
        }
    }

    private function resolvedNodeUrl(array $node, MenuItemType $type, ?Page $page): ?string
    {
        if ($type === MenuItemType::Link) {
            return $node['url'] ?? '#';
        }

        if (in_array($type, [MenuItemType::Mega, MenuItemType::Group], true)) {
            if (filled($node['url'] ?? null)) {
                return $node['url'];
            }

            if (isset($node['hub_slug'])) {
                $hub = Page::query()->where('slug', $node['hub_slug'])->first();

                return $hub?->publicUrl();
            }
        }

        return null;
    }
}
