<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

it('keeps front and block blades free of hardcoded hex colors', function () {
    $paths = [
        ...File::allFiles(resource_path('views/front')),
        ...File::allFiles(resource_path('views/blocks')),
    ];

    foreach ($paths as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $contents = $file->getContents();

        expect($contents)
            ->not->toMatch('/#[0-9a-fA-F]{3,8}\b/')
            ->and($file->getRelativePathname());
    }
});

it('renders one h1 and the correct division accent on each home', function (string $path, string $accent) {
    $this->seed(DatabaseSeeder::class);

    $html = $this->get($path)->assertOk()->getContent();

    expect(preg_match_all('/<h1\b/i', $html))->toBe(1)
        ->and($html)->toContain('--ce-accent: '.$accent);
})->with([
    'image' => ['/', '#2563EB'],
    'video' => ['/video', '#6D28D9'],
    'it' => ['/it', '#0F766E'],
]);

it('renders an inner content page without horizontal layout breakage markers', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/about/')
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('overflow-x-clip', false);
});
