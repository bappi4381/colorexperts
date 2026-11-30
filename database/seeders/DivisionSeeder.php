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
                'name' => 'Image Editing',
                'slug' => 'image',
                'url_prefix' => null,
                'tagline' => null,
                'accent_color' => '#2563EB',
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 0,
                'has_quote' => true,
                'has_payment' => true,
                'cta_label' => 'Get a Quote',
                'cta_url' => '/get-a-quote',
            ],
            [
                'name' => 'Video Production',
                'slug' => 'video',
                'url_prefix' => 'video',
                'tagline' => null,
                'accent_color' => '#6D28D9',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 1,
                'has_quote' => true,
                'has_payment' => true,
                'cta_label' => 'Get a Quote',
                'cta_url' => '/video/get-a-quote',
            ],
            [
                'name' => 'IT Services',
                'slug' => 'it',
                'url_prefix' => 'it',
                'tagline' => null,
                'accent_color' => '#0F766E',
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 2,
                'has_quote' => false,
                'has_payment' => false,
                'cta_label' => 'Contact Us',
                'cta_url' => '/it/contact',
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
