<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Old CMS slugs → live WordPress paths (no leading/trailing slash in keys).
     *
     * @var array<string, string>
     */
    private array $slugMap = [
        'clipping-path' => 'clipping-path-service',
        'photoshop-shadow' => 'photoshop-shadow-creation',
        'ghost-mannequin-effect' => 'ghost-mannequin-effects-photoshop',
    ];

    /**
     * Run the migrations.
     *
     * DB backup before this step (shared/prod):
     * mysqldump -u root colorexperts > backup-before-slice-b.sql
     */
    public function up(): void
    {
        foreach ($this->slugMap as $oldSlug => $newSlug) {
            DB::table('pages')
                ->where('slug', $oldSlug)
                ->update([
                    'slug' => $newSlug,
                    'updated_at' => now(),
                ]);

            DB::table('redirects')->updateOrInsert(
                ['from_path' => $oldSlug],
                [
                    'to_path' => '/'.$newSlug.'/',
                    'status' => 301,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->slugMap as $oldSlug => $newSlug) {
            DB::table('pages')
                ->where('slug', $newSlug)
                ->update([
                    'slug' => $oldSlug,
                    'updated_at' => now(),
                ]);

            DB::table('redirects')
                ->where('from_path', $oldSlug)
                ->delete();
        }
    }
};
