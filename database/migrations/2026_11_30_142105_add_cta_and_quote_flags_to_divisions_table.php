<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            $table->boolean('has_quote')->default(true)->after('is_active');
            $table->boolean('has_payment')->default(true)->after('has_quote');
            $table->string('cta_label')->nullable()->after('has_payment');
            $table->string('cta_url')->nullable()->after('cta_label');
        });
    }

    public function down(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            $table->dropColumn(['has_quote', 'has_payment', 'cta_label', 'cta_url']);
        });
    }
};
