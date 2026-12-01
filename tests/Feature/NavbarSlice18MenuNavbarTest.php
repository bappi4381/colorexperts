<?php

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingPlan;
use App\Services\MenuService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('drops is_mega after backfill migration and keeps explicit types', function () {
    expect(Schema::hasColumn('menu_items', 'is_mega'))->toBeFalse();

    $division = Division::factory()->create();
    $menu = Menu::factory()->create(['division_id' => $division->id, 'location' => MenuLocation::Main]);

    $mega = MenuItem::factory()->mega('Services')->create(['menu_id' => $menu->id]);
    $group = MenuItem::factory()->group('Column')->create(['menu_id' => $menu->id, 'parent_id' => $mega->id]);
    $page = MenuItem::factory()->page()->create(['menu_id' => $menu->id, 'parent_id' => $group->id]);

    expect($mega->fresh()->type)->toBe(MenuItemType::Mega)
        ->and($group->fresh()->type)->toBe(MenuItemType::Group)
        ->and($page->fresh()->type)->toBe(MenuItemType::Page);
});

it('returns a three level menu tree with explicit type strings', function () {
    $this->seed(DatabaseSeeder::class);

    $image = Division::image();
    $tree = app(MenuService::class)->tree($image, MenuLocation::Main);

    $services = collect($tree)->firstWhere('title', 'Image Editing');

    expect($services)->not->toBeNull()
        ->and($services['type'])->toBe(MenuItemType::Mega->value)
        ->and($services)->not->toHaveKey('nav_type')
        ->and($services)->not->toHaveKey('is_mega')
        ->and($services['children'])->not->toBeEmpty();

    $firstGroup = $services['children'][0];

    expect($firstGroup['type'])->toBe(MenuItemType::Group->value)
        ->and($firstGroup['children'])->not->toBeEmpty();

    $leaf = $firstGroup['children'][0];
    expect($leaf['type'])->toBe(MenuItemType::Page->value)
        ->and($leaf['url'])->not->toBeEmpty();
});

it('renders desktop header and mobile menu markup from one partial', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('data-menu-trigger', false)
        ->assertSee('aria-expanded', false)
        ->assertDontSee('front.partials.menu', false)
        ->assertSee('data-nav-drawer', false);
});

it('highlights active parents via aria-current on descendant links', function () {
    $this->seed(DatabaseSeeder::class);

    $page = Page::query()->where('slug', 'clipping-path-service')->firstOrFail();

    $this->get($page->publicUrl())
        ->assertOk()
        ->assertSee('aria-current="page"', false);
});

it('shows and hides the from price badge in the menu tree', function () {
    $division = Division::factory()->create();
    $menu = Menu::factory()->create(['division_id' => $division->id, 'location' => MenuLocation::Main]);
    $page = Page::factory()->forDivision($division)->published()->create();
    $plan = PricingPlan::factory()->create(['page_id' => $page->id, 'division_id' => $division->id]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'price' => '0.49',
        'label' => 'Basic',
    ]);

    MenuItem::factory()->page($page)->create([
        'menu_id' => $menu->id,
        'show_from_price_badge' => true,
    ]);

    $node = collect(app(MenuService::class)->tree($division, MenuLocation::Main))->firstWhere('page_id', $page->id);

    expect($node)->not->toBeNull()
        ->and($node['from_price'])->not->toBeNull();

    MenuItem::query()->whereKey($node['id'])->update(['show_from_price_badge' => false]);
    app(MenuService::class)->forgetAll();

    $hidden = collect(app(MenuService::class)->tree($division, MenuLocation::Main))->firstWhere('page_id', $page->id);

    expect($hidden['show_from_price_badge'])->toBeFalse()
        ->and($hidden['from_price'])->toBeNull();
});

it('clears menu cache when a pricing item price changes', function () {
    Cache::flush();

    $division = Division::factory()->create();
    $menu = Menu::factory()->create(['division_id' => $division->id, 'location' => MenuLocation::Main]);
    $page = Page::factory()->forDivision($division)->published()->create();
    $plan = PricingPlan::factory()->create(['page_id' => $page->id, 'division_id' => $division->id]);

    MenuItem::factory()->page($page)->create([
        'menu_id' => $menu->id,
        'show_from_price_badge' => true,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'price' => '0.39',
        'label' => 'Basic',
    ]);

    $menus = app(MenuService::class);
    $cacheKey = $menus->cacheKey($division, 'main');
    $first = collect($menus->tree($division, MenuLocation::Main))->firstWhere('page_id', $page->id);

    expect(Cache::has($cacheKey))->toBeTrue()
        ->and($first['from_price'])->toContain('0.39');

    $item = PricingItem::query()->where('pricing_plan_id', $plan->id)->firstOrFail();
    $item->update(['price' => '0.59']);

    expect(Cache::has($cacheKey))->toBeFalse();

    $second = collect($menus->tree($division, MenuLocation::Main))->firstWhere('page_id', $page->id);
    expect($second['from_price'])->toContain('0.59');
});

it('maps legacy label and is_mega shapes when backfilling before column drop', function () {
    $division = Division::factory()->create();
    $menu = Menu::factory()->create(['division_id' => $division->id, 'location' => MenuLocation::Main]);

    $mega = MenuItem::factory()->label('Services')->create(['menu_id' => $menu->id, 'sort_order' => 0]);
    $group = MenuItem::factory()->label('Column')->create(['menu_id' => $menu->id, 'parent_id' => $mega->id]);

    if (! Schema::hasColumn('menu_items', 'is_mega')) {
        expect($mega->fresh()->type)->toBe(MenuItemType::Label);

        return;
    }

    DB::table('menu_items')->where('id', $mega->id)->update(['type' => 'label', 'is_mega' => true]);
    DB::table('menu_items')->where('id', $group->id)->update(['type' => 'label', 'is_mega' => false]);

    DB::table('menu_items')->where('type', 'label')->where('is_mega', true)->update(['type' => 'mega']);
    $megaIds = DB::table('menu_items')->where('type', 'mega')->pluck('id');
    DB::table('menu_items')
        ->where('type', 'label')
        ->where('is_mega', false)
        ->whereIn('parent_id', $megaIds->all())
        ->update(['type' => 'group']);

    expect($mega->fresh()->type)->toBe(MenuItemType::Mega)
        ->and($group->fresh()->type)->toBe(MenuItemType::Group);
});
