<?php

namespace Database\Seeders;

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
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
    }

    private function seedDivisionMenus(Division $division): void
    {
        $prefix = match ($division->slug) {
            'video' => 'video-',
            'it' => 'it-',
            default => '',
        };

        $pricingSlug = $prefix === '' ? 'pricing-plan' : $prefix.'pricing';

        $main = Menu::query()->where('division_id', $division->id)->where('location', MenuLocation::Main->value)->first();
        $footer = Menu::query()->where('division_id', $division->id)->where('location', MenuLocation::Footer->value)->first();

        $blogUrl = $division->blogUrl();
        $portfolioUrl = $division->portfolioUrl();

        if ($main) {
            $mainItems = [
                ['title' => 'Portfolio', 'url' => $portfolioUrl],
                ['title' => 'Blog', 'url' => $blogUrl],
                ['title' => 'About', 'slug' => $prefix.'about'],
            ];

            if ($division->slug !== 'it') {
                array_unshift($mainItems, ['title' => 'Pricing', 'slug' => $pricingSlug]);
            }

            $this->replaceMenuItems($main, $mainItems);
        }

        if ($footer) {
            $contactUrl = match ($division->slug) {
                'video' => '/video/contact',
                'it' => '/it/contact',
                default => '/contact',
            };

            $this->replaceMenuItems($footer, [
                ['title' => 'About', 'slug' => $prefix.'about'],
                ['title' => 'Blog', 'url' => $blogUrl],
                ['title' => 'Portfolio', 'url' => $portfolioUrl],
                ['title' => 'Career', 'slug' => $prefix.'career'],
                ['title' => 'Contact', 'url' => $contactUrl],
            ]);
        }
    }

    /**
     * @param  list<array{title: string, slug?: string, url?: string}>  $items
     */
    private function replaceMenuItems(Menu $menu, array $items): void
    {
        DB::transaction(function () use ($menu, $items): void {
            MenuItem::query()->where('menu_id', $menu->id)->delete();

            foreach (array_values($items) as $index => $item) {
                $page = isset($item['slug'])
                    ? Page::query()->where('slug', $item['slug'])->first()
                    : null;

                $url = $item['url'] ?? null;

                MenuItem::query()->create([
                    'menu_id' => $menu->id,
                    'parent_id' => null,
                    'type' => $page ? MenuItemType::Page : MenuItemType::Link,
                    'page_id' => $page?->id,
                    'title' => $item['title'],
                    'url' => $page ? null : ($url ?: '#'),
                    'target' => '_self',
                    'is_mega' => false,
                    'is_active' => true,
                    'sort_order' => $index,
                ]);
            }
        });
    }
}
