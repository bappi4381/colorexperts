<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Map legacy menu item shapes onto navbar v2 types without deleting rows.
 *
 * Mapping:
 * - (label, is_mega=true)  -> mega   (keep is_mega=true)
 * - (label, is_mega=false) whose parent is mega -> group
 * - page / link / other labels unchanged
 *
 * down():
 * - mega  -> label + is_mega=true
 * - group -> label + is_mega=false
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('menu_items')
            ->where('type', 'label')
            ->where('is_mega', true)
            ->update(['type' => 'mega']);

        $megaIds = DB::table('menu_items')
            ->where('type', 'mega')
            ->pluck('id');

        if ($megaIds->isNotEmpty()) {
            DB::table('menu_items')
                ->where('type', 'label')
                ->where('is_mega', false)
                ->whereIn('parent_id', $megaIds->all())
                ->update(['type' => 'group']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menu_items')
            ->where('type', 'mega')
            ->update([
                'type' => 'label',
                'is_mega' => true,
            ]);

        DB::table('menu_items')
            ->where('type', 'group')
            ->update([
                'type' => 'label',
                'is_mega' => false,
            ]);
    }
};
