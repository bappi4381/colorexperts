<?php

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $slugs = [
            'blog',
            'portfolio',
            'contact',
            'payment',
            'upload-files',
            'video-blog',
            'video-portfolio',
            'video-contact',
            'video-payment',
            'video-upload-files',
            'it-blog',
            'it-portfolio',
            'it-contact',
            'it-upload-files',
            'it-payment',
        ];

        $pageIds = Page::query()
            ->whereIn('slug', $slugs)
            ->pluck('id');

        if ($pageIds->isNotEmpty()) {
            MenuItem::query()->whereIn('page_id', $pageIds)->delete();
            Page::query()->whereIn('id', $pageIds)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
