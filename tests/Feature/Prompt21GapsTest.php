<?php

use App\Enums\MenuLocation;
use App\Filament\Pages\MenuBuilder;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('saves the seeded image main menu without changing mega links', function () {
    $this->seed(DatabaseSeeder::class);

    $image = Division::image();
    $menu = Menu::query()
        ->where('division_id', $image->id)
        ->where('location', MenuLocation::Main->value)
        ->firstOrFail();

    $before = MenuItem::query()->where('menu_id', $menu->id)->orderBy('id')->get()->map(
        fn (MenuItem $item): array => [
            'type' => $item->type->value,
            'title' => $item->title,
            'url' => $item->url,
            'parent_id' => $item->parent_id,
            'sort_order' => $item->sort_order,
        ],
    )->values()->all();

    $videoMega = MenuItem::query()
        ->where('menu_id', $menu->id)
        ->where('title', 'Video Production')
        ->first();

    expect($videoMega?->url)->toBe(Division::video()->homeUrl());

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(MenuBuilder::class, [
        'division' => $image->id,
        'location' => 'main',
    ])->call('save')->assertHasNoErrors();

    $after = MenuItem::query()->where('menu_id', $menu->id)->orderBy('id')->get()->map(
        fn (MenuItem $item): array => [
            'type' => $item->type->value,
            'title' => $item->title,
            'url' => $item->url,
            'parent_id' => $item->parent_id,
            'sort_order' => $item->sort_order,
        ],
    )->values()->all();

    expect($after)->toBe($before);
});

it('includes upload files exactly once in the desktop header', function () {
    $this->seed(DatabaseSeeder::class);

    $html = $this->get('/')->assertOk()->getContent();

    if (! preg_match('/<nav[^>]*ce-primary-nav[^>]*>[\s\S]*?<\/nav>/i', $html, $matches)) {
        test()->fail('Desktop primary nav not found.');
    }

    expect(substr_count($matches[0], 'Upload Files'))->toBe(1);
});

it('marks placeholder pages noindex and excludes them from the sitemap', function () {
    $this->seed(DatabaseSeeder::class);

    $page = Page::query()->where('slug', 'clipping-path-service')->firstOrFail();

    $this->get($page->publicUrl())
        ->assertOk()
        ->assertSee('noindex', false);

    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)->not->toContain(url('/clipping-path-service/'));
});

it('lists placeholder pages from the artisan command', function () {
    $this->seed(DatabaseSeeder::class);

    $exit = Artisan::call('content:placeholders');

    expect($exit)->toBe(1)
        ->and(Artisan::output())->toContain('clipping-path-service');
});
