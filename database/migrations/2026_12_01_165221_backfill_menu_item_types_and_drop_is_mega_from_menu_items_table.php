<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finalize navbar v2 types and remove the legacy is_mega column.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('menu_items', 'is_mega')) {
            return;
        }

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

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn('is_mega');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('menu_items', 'is_mega')) {
            return;
        }

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->boolean('is_mega')->default(false)->after('target');
        });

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
