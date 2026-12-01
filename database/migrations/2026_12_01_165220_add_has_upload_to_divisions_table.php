<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table): void {
            $table->boolean('has_upload')->default(true)->after('has_payment');
        });

        DB::table('divisions')->update([
            'has_upload' => DB::raw('has_payment'),
        ]);
    }

    public function down(): void
    {
        Schema::table('divisions', function (Blueprint $table): void {
            $table->dropColumn('has_upload');
        });
    }
};
