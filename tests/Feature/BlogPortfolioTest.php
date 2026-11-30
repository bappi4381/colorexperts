<?php

use App\Models\Division;
use App\Models\PortfolioItem;
use App\Models\Post;
use App\Models\PostCategory;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, SettingsSeeder::class, MenuSeeder::class]);
});

it('renders the blog list and article for a division', function () {
    $image = Division::image();
    $category = PostCategory::factory()->create(['name' => 'Tips', 'slug' => 'tips']);

    $post = Post::factory()
        ->forDivision($image)
        ->forCategory($category)
        ->published()
        ->create([
            'title' => 'Clipping Path Basics',
            'slug' => 'clipping-path-basics',
            'meta_title' => 'SEO Clipping Path',
            'meta_description' => 'Learn clipping path tips.',
            'content' => '<p>Article body content.</p>',
        ]);

    $this->get('/blog')
        ->assertOk()
        ->assertSee('Clipping Path Basics', false)
        ->assertSee('Tips', false);

    $this->get('/blog/clipping-path-basics')
        ->assertOk()
        ->assertSee('Clipping Path Basics', false)
        ->assertSee('Article body content.', false)
        ->assertSee('SEO Clipping Path', false)
        ->assertSee('Learn clipping path tips.', false);

    expect($post->fresh())->not->toBeNull();
});

it('hides another division post from this division blog list', function () {
    $image = Division::image();
    $video = Division::video();

    Post::factory()->forDivision($image)->published()->create([
        'title' => 'Image Only Post',
        'slug' => 'image-only-post',
    ]);

    Post::factory()->forDivision($video)->published()->create([
        'title' => 'Video Only Post',
        'slug' => 'video-only-post',
    ]);

    $this->get('/blog')
        ->assertOk()
        ->assertSee('Image Only Post', false)
        ->assertDontSee('Video Only Post', false);

    $this->get('/video/blog')
        ->assertOk()
        ->assertSee('Video Only Post', false)
        ->assertDontSee('Image Only Post', false);

    $this->get('/blog/video-only-post')->assertNotFound();
    $this->get('/video/blog/image-only-post')->assertNotFound();
});

it('filters portfolio items by division query string', function () {
    $image = Division::image();
    $video = Division::video();
    $it = Division::it();

    PortfolioItem::factory()->forDivision($image)->create(['title' => 'Image Retouch Sample']);
    PortfolioItem::factory()->forDivision($video)->video()->create(['title' => 'Video Grade Sample']);
    PortfolioItem::factory()->forDivision($it)->create(['title' => 'IT Case Sample']);

    $this->get('/portfolio')
        ->assertOk()
        ->assertSee('Image Retouch Sample', false)
        ->assertSee('Video Grade Sample', false)
        ->assertSee('IT Case Sample', false);

    $this->get('/portfolio?division=video')
        ->assertOk()
        ->assertSee('Video Grade Sample', false)
        ->assertDontSee('Image Retouch Sample', false)
        ->assertDontSee('IT Case Sample', false);

    $this->get('/it/portfolio?division=image')
        ->assertOk()
        ->assertSee('Image Retouch Sample', false)
        ->assertDontSee('Video Grade Sample', false);
});

it('includes shared posts on every division blog', function () {
    Post::factory()->published()->create([
        'title' => 'Shared Company News',
        'slug' => 'shared-company-news',
        'division_id' => null,
    ]);

    $this->get('/blog')->assertOk()->assertSee('Shared Company News', false);
    $this->get('/video/blog')->assertOk()->assertSee('Shared Company News', false);
    $this->get('/it/blog')->assertOk()->assertSee('Shared Company News', false);
});
