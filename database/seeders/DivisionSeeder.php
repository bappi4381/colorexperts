<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $divisions = [
            [
                'name' => 'Image',
                'slug' => 'image',
                'url_prefix' => null,
                'tagline' => null,
                'accent_color' => '#E11D48',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 0,
            ],
            [
                'name' => 'Video',
                'slug' => 'video',
                'url_prefix' => 'video',
                'tagline' => null,
                'accent_color' => '#7C3AED',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'IT',
                'slug' => 'it',
                'url_prefix' => 'it',
                'tagline' => null,
                'accent_color' => '#0F766E',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($divisions as $division) {
            Division::query()->updateOrCreate(
                ['slug' => $division['slug']],
                $division,
            );
        }
    }
}
