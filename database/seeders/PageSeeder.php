<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Division;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $homeSlugs = [
            'image' => 'home',
            'video' => 'video-home',
            'it' => 'it-home',
        ];

        foreach (Division::query()->orderBy('sort_order')->get() as $division) {
            $slug = $homeSlugs[$division->slug] ?? sprintf('%s-home', $division->slug);

            Page::query()->updateOrCreate(
                [
                    'division_id' => $division->id,
                    'is_home' => true,
                ],
                [
                    'title' => 'Home',
                    'slug' => $slug,
                    'template' => PageTemplate::Home,
                    'blocks' => [],
                    'status' => PageStatus::Published,
                    'published_at' => now(),
                    'show_in_menu' => false,
                    'sort_order' => 0,
                ],
            );
        }
    }
}
