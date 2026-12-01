<?php

use App\Blocks\BlockRegistry;
use App\Enums\PageTemplate;
use App\Models\Division;
use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, SettingsSeeder::class, MenuSeeder::class]);
});

it('renders each template with a page header', function (PageTemplate $template) {
    $image = Division::image();

    $page = Page::factory()->forDivision($image)->published()->create([
        'title' => $template->getLabel().' Sample',
        'slug' => $template->value.'-sample-page',
        'template' => $template,
        'excerpt' => 'Sample excerpt for '.$template->value,
        'is_home' => false,
        'blocks' => [],
    ]);

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertSee($page->title, false)
        ->assertSee('ce-page-header', false)
        ->assertSee($image->name, false);
})->with([
    'service' => PageTemplate::Service,
    'image_service' => PageTemplate::ImageService,
    'image_sub_service' => PageTemplate::ImageSubService,
    'form' => PageTemplate::Form,
    'content' => PageTemplate::Content,
    'contact' => PageTemplate::Contact,
    'standard' => PageTemplate::Standard,
    'pricing' => PageTemplate::Pricing,
]);

it('falls back to the content template for an unknown template value', function () {
    $image = Division::image();

    $page = Page::factory()->forDivision($image)->published()->create([
        'title' => 'Legacy Mystery',
        'slug' => 'legacy-mystery-page',
        'template' => PageTemplate::Standard,
        'blocks' => [],
    ]);

    DB::table('pages')
        ->where('id', $page->id)
        ->update(['template' => 'not-a-real-template']);

    $fresh = Page::query()->findOrFail($page->id);

    expect($fresh->getRawOriginal('template'))->toBe('not-a-real-template')
        ->and($fresh->resolvedTemplate())->toBe(PageTemplate::Content)
        ->and($fresh->resolvedTemplate()->viewName())->toBe('content');

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertSee('Legacy Mystery', false)
        ->assertSee('ce-page-header', false);
});

it('does not render a quote_form block on IT pages', function () {
    $it = Division::it();

    $page = Page::factory()->forDivision($it)->published()->create([
        'title' => 'IT About',
        'slug' => 'it-about-quote-hidden',
        'template' => PageTemplate::Content,
        'blocks' => [
            [
                'type' => 'quote_form',
                'data' => [
                    'eyebrow' => 'Quote',
                    'section_title' => 'Should not show',
                    'intro_text' => '',
                ],
            ],
            [
                'type' => 'rich_text',
                'data' => [
                    'content' => '<p>Visible IT copy</p>',
                ],
            ],
        ],
    ]);

    $html = $this->get('/'.$page->slug.'/')->assertOk()->getContent();

    expect($html)->toContain('Visible IT copy')
        ->and($html)->not->toContain('Should not show')
        ->and($html)->not->toContain('data-quote-form')
        ->and($html)->not->toContain('data-type="quote_form"');
});

it('maps standard and contact templates to content and form views', function () {
    expect(PageTemplate::Standard->viewName())->toBe('content')
        ->and(PageTemplate::Contact->viewName())->toBe('form')
        ->and(PageTemplate::Content->viewName())->toBe('content')
        ->and(PageTemplate::Form->viewName())->toBe('form');
});

it('maps legacy service and image service templates to the image_service view', function () {
    expect(PageTemplate::Service->viewName())->toBe('image_service')
        ->and(PageTemplate::ImageService->viewName())->toBe('image_service')
        ->and(PageTemplate::ImageSubService->viewName())->toBe('image_sub_service');
});

it('renders image sub-service breadcrumb and sibling links', function () {
    $image = Division::image();

    $parent = Page::factory()->forDivision($image)->published()->create([
        'title' => 'Photo Retouching',
        'slug' => 'photo-retouching-parent-nav',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    $sibling = Page::factory()->forDivision($image)->published()->create([
        'title' => 'Photo Restoration',
        'slug' => 'photo-restoration-sibling-nav',
        'template' => PageTemplate::ImageSubService,
        'parent_id' => $parent->id,
        'blocks' => [],
    ]);

    $page = Page::factory()->forDivision($image)->published()->create([
        'title' => 'High End Retouching',
        'slug' => 'high-end-retouching-nav',
        'template' => PageTemplate::ImageSubService,
        'parent_id' => $parent->id,
        'excerpt' => 'Sub-service excerpt',
        'blocks' => [],
    ]);

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertSee($image->name, false)
        ->assertSee('Photo Retouching', false)
        ->assertSee('High End Retouching', false)
        ->assertSee('Photo Restoration', false)
        ->assertSee('/'.$sibling->slug.'/', false)
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('aria-label="Related services"', false);
});

it('hides quote and pricing blocks from the IT filament picker', function () {
    $it = Division::it();
    $image = Division::image();

    $itBlocks = collect(app(BlockRegistry::class)->filamentBuilderBlocks(
        PageTemplate::Home->allowedBlocks(),
        $it,
    ))->map->getName()->all();

    $imageBlocks = collect(app(BlockRegistry::class)->filamentBuilderBlocks(
        PageTemplate::Home->allowedBlocks(),
        $image,
    ))->map->getName()->all();

    expect($itBlocks)->not->toContain('quote_form')
        ->and($itBlocks)->not->toContain('pricing_cards')
        ->and($imageBlocks)->toContain('quote_form');
});
