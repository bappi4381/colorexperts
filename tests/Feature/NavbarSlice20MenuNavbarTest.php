<?php

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Models\Division;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MenuPagesSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function assertMenuResolves(array $nodes): void
{
    foreach ($nodes as $node) {
        if (($node['type'] ?? '') === 'page' && filled($node['url'] ?? null)) {
            expect(Page::query()->find($node['page_id'])?->status)->toBe(PageStatus::Published);
        }

        if (($node['type'] ?? '') === 'link' && filled($node['url'] ?? null) && ! str_starts_with($node['url'], 'http')) {
            $path = parse_url($node['url'], PHP_URL_PATH) ?: '/';
            test()->get($path)->assertSuccessful();
        }

        if (($node['children'] ?? []) !== []) {
            assertMenuResolves($node['children']);
        }
    }
}

it('seeds menu pages and items idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $menus = MenuItem::query()->count();
    $pages = Page::query()->count();

    $this->seed([MenuPagesSeeder::class, MenuSeeder::class]);

    expect(MenuItem::query()->count())->toBe($menus)
        ->and(Page::query()->count())->toBe($pages);
});

it('resolves every active main menu item to a published page or valid route', function () {
    $this->seed(DatabaseSeeder::class);

    foreach (Division::navigation() as $division) {
        assertMenuResolves(app(MenuService::class)->tree($division, MenuLocation::Main));
    }
});

it('renders five mega columns for image editing and three for video production', function () {
    $this->seed(DatabaseSeeder::class);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('--mega-cols: 5;')
        ->and($html)->toContain('--mega-cols: 3;');
});

it('does not show upload or quote links for the it division menu', function () {
    $this->seed(DatabaseSeeder::class);

    $tree = collect(app(MenuService::class)->tree(Division::it(), MenuLocation::Main));

    $titles = $tree
        ->flatMap(function (array $node): array {
            $walk = function (array $n) use (&$walk): array {
                $out = [$n['title'] ?? ''];
                foreach ($n['children'] ?? [] as $child) {
                    $out = array_merge($out, $walk($child));
                }

                return $out;
            };

            return $walk($node);
        })
        ->map(fn (?string $title) => strtolower((string) $title));

    expect($titles->contains('upload files'))->toBeFalse()
        ->and($titles->contains('get a quote'))->toBeFalse()
        ->and($titles->contains('price'))->toBeFalse()
        ->and($titles->contains('payment'))->toBeFalse();
});

it('uses logo flex-none and primary nav layout classes', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('ce-site-logo', false)
        ->assertSee('shrink-0', false)
        ->assertSee('ce-primary-nav', false)
        ->assertDontSee('ce-division-switch', false)
        ->assertDontSee('aria-label="Divisions"', false);
});

it('exposes image editing mega menu with explicit mega type', function () {
    $this->seed(DatabaseSeeder::class);

    $mega = collect(app(MenuService::class)->tree(Division::image(), MenuLocation::Main))
        ->firstWhere('title', 'Image Editing');

    expect($mega)->not->toBeNull()
        ->and($mega['type'])->toBe(MenuItemType::Mega->value)
        ->and($mega['children'])->toHaveCount(5);
});
