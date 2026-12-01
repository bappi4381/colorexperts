<?php

use App\Enums\PageStatus;
use App\Models\Division;
use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

it('uses the division root for home pages instead of the slug path', function () {
    $image = Division::image();
    $video = Division::video();

    $imageHome = Page::factory()->create([
        'division_id' => $image->id,
        'title' => 'Image Home',
        'slug' => 'home',
        'is_home' => true,
    ]);
    $imageHome->load('division');

    $videoHome = Page::factory()->create([
        'division_id' => $video->id,
        'title' => 'Video Home',
        'slug' => 'video-home',
        'is_home' => true,
    ]);
    $videoHome->load('division');

    $regular = Page::factory()->create([
        'division_id' => $image->id,
        'title' => 'Clipping path',
        'slug' => 'clipping-path-service',
        'is_home' => false,
    ]);

    expect($imageHome->publicUrl())->toBe('/')
        ->and($videoHome->publicUrl())->toBe('/video')
        ->and($regular->publicUrl())->toBe('/clipping-path-service/');
});

it('redirects an image home slug url to the division root', function () {
    $image = Division::image();

    Page::factory()->create([
        'division_id' => $image->id,
        'title' => 'Home',
        'slug' => 'home',
        'is_home' => true,
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    $this->get('/home/')->assertRedirect('/');
});
