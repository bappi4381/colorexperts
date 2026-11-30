<?php

use App\Enums\QuoteStatus;
use App\Models\Division;
use App\Models\Post;
use App\Models\QuoteRequest;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, SettingsSeeder::class, MenuSeeder::class, PageSeeder::class]);
});

it('serves robots.txt and sitemap.xml', function () {
    Post::factory()->published()->create([
        'title' => 'Sitemap Post',
        'slug' => 'sitemap-post',
        'division_id' => Division::image()->id,
    ]);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap:', false)
        ->assertSee('Disallow: /admin', false);

    $sitemap = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $body = $sitemap->getContent();

    expect($body)->toContain(url('/'))
        ->and($body)->toContain(url('/blog'))
        ->and($body)->toContain(url('/portfolio'))
        ->and($body)->toContain(url('/blog/sitemap-post'));
});

it('renders a styled 404 page', function () {
    $this->get('/this-page-definitely-missing-xyz')
        ->assertNotFound()
        ->assertSee('Page not found', false)
        ->assertSee('Back to home', false);
});

it('cleans closed quote attachments past retention', function () {
    Storage::fake('public');

    $quote = QuoteRequest::factory()->forDivision(Division::image())->create([
        'status' => QuoteStatus::Paid,
        'updated_at' => now()->subDays(120),
    ]);

    $quote->addMediaFromString('fake-bytes')
        ->usingFileName('sample.jpg')
        ->toMediaCollection('attachments');

    expect($quote->fresh()->getMedia('attachments'))->toHaveCount(1);

    Artisan::call('quote:cleanup-attachments', ['--days' => 90]);

    expect($quote->fresh()->getMedia('attachments'))->toHaveCount(0);
});

it('includes canonical tags on the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('rel="canonical"', false)
        ->assertSee('property="og:title"', false);
});
