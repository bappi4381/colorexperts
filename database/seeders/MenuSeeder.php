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

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Each division owns its own Main + Footer menus (edited in Menu Builder).
     * Trees use navbar v2 types (mega/group) while keeping is_mega dual-read.
     */
    public function run(): void
    {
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

        if ($main) {
            $this->replaceMenuTree($main, $this->mainTreeFor($division));
        }

        if ($footer) {
            $this->replaceMenuTree($footer, $this->footerTreeFor($division));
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
    private function footerTreeFor(Division $division): array
    {
        $prefix = match ($division->slug) {
            'video' => 'video-',
            'it' => 'it-',
            default => '',
        };

        return [
            ['title' => 'About', 'slug' => $prefix.'about'],
            ['title' => 'Blog', 'url' => $division->blogUrl()],
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'Career', 'slug' => $prefix.'career'],
            ['title' => 'Contact', 'slug' => $prefix.'contact'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function imageMainTree(Division $division): array
    {
        return [
            ['title' => 'Home', 'url' => $division->homeUrl()],
            [
                'title' => 'Services',
                'type' => MenuItemType::Mega,
                'is_mega' => true,
                'children' => [
                    [
                        'title' => 'Remove Background',
                        'type' => MenuItemType::Group,
                        'children' => [
                            ['title' => 'Clipping Path', 'slug' => 'clipping-path-service', 'show_price' => true],
                            ['title' => 'Ghost Mannequin', 'slug' => 'ghost-mannequin-effects-photoshop', 'show_price' => true],
                            ['title' => 'Image Masking', 'slug' => 'photoshop-masking-services', 'show_price' => true],
                            ['title' => 'Shadow Creation', 'slug' => 'photoshop-shadow-creation', 'show_price' => true],
                        ],
                    ],
                    [
                        'title' => 'Photo Retouching',
                        'type' => MenuItemType::Group,
                        'children' => [
                            ['title' => 'Photo Retouching', 'slug' => 'photo-retouching-service', 'show_price' => true],
                            ['title' => 'Color Correction', 'slug' => 'photoshop-color-correction', 'show_price' => true],
                        ],
                    ],
                    [
                        'title' => 'Pricing & plans',
                        'type' => MenuItemType::Group,
                        'children' => [
                            ['title' => 'Pricing', 'slug' => 'pricing-plan'],
                            ['title' => 'FTP Tutorial', 'slug' => 'ftp-tutorial'],
                        ],
                    ],
                ],
            ],
            ['title' => 'Pricing', 'slug' => 'pricing-plan'],
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'About', 'slug' => 'about'],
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
                'title' => 'Services',
                'type' => MenuItemType::Mega,
                'is_mega' => true,
                'children' => [
                    [
                        'title' => 'Editing',
                        'type' => MenuItemType::Group,
                        'children' => [
                            ['title' => 'Video Editing', 'slug' => 'video-editing', 'show_price' => true],
                            ['title' => 'Audio Editing', 'slug' => 'audio-editing', 'show_price' => true],
                        ],
                    ],
                    [
                        'title' => 'Animation',
                        'type' => MenuItemType::Group,
                        'children' => [
                            ['title' => '2D Animation', 'slug' => '2d-animation', 'show_price' => true],
                            ['title' => '3D Animation', 'slug' => '3d-animation', 'show_price' => true],
                            ['title' => 'Story Boarding', 'slug' => 'story-boarding', 'show_price' => true],
                        ],
                    ],
                    [
                        'title' => 'Pricing & plans',
                        'type' => MenuItemType::Group,
                        'children' => [
                            ['title' => 'Pricing', 'slug' => 'video-pricing'],
                            ['title' => 'FTP Tutorial', 'slug' => 'video-ftp-tutorial'],
                        ],
                    ],
                ],
            ],
            ['title' => 'Pricing', 'slug' => 'video-pricing'],
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'About', 'slug' => 'video-about'],
        ];
    }

    /**
     * REPLACE WITH REAL IT SERVICES — placeholder links only.
     *
     * @return list<array<string, mixed>>
     */
    private function itMainTree(Division $division): array
    {
        return [
            ['title' => 'Home', 'url' => $division->homeUrl()],
            [
                // REPLACE WITH REAL IT SERVICES
                'title' => 'Services',
                'type' => MenuItemType::Mega,
                'is_mega' => true,
                'children' => [
                    [
                        // REPLACE WITH REAL IT SERVICES
                        'title' => 'Solutions',
                        'type' => MenuItemType::Group,
                        'children' => [
                            // REPLACE WITH REAL IT SERVICES
                            ['title' => 'Web development', 'url' => $division->homeUrl()],
                            // REPLACE WITH REAL IT SERVICES
                            ['title' => 'App development', 'url' => $division->homeUrl()],
                            // REPLACE WITH REAL IT SERVICES
                            ['title' => 'UI/UX design', 'url' => $division->homeUrl()],
                            // REPLACE WITH REAL IT SERVICES
                            ['title' => 'Maintenance and support', 'url' => $division->homeUrl()],
                        ],
                    ],
                ],
            ],
            ['title' => 'Portfolio', 'url' => $division->portfolioUrl()],
            ['title' => 'About', 'slug' => 'it-about'],
            ['title' => 'Contact', 'slug' => 'it-contact'],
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

            $isMega = $type === MenuItemType::Mega
                || ($parentId === null && (bool) ($node['is_mega'] ?? false));

            // New mega-linked pages opt in via show_price; existing rows keep DB defaults otherwise.
            $showPrice = $type === MenuItemType::Page && (bool) ($node['show_price'] ?? false);

            $item = MenuItem::query()->create([
                'menu_id' => $menu->id,
                'parent_id' => $parentId,
                'type' => $type,
                'page_id' => $type === MenuItemType::Page ? $page?->id : null,
                'title' => $node['title'] ?? ($page?->title),
                'url' => $type === MenuItemType::Link ? ($node['url'] ?? '#') : null,
                'target' => '_self',
                'is_mega' => $isMega,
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
}
