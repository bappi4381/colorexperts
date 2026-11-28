<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_categories', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('header_color')->nullable();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->string('starts_from_price')->nullable();
            $table->string('unit_label')->nullable();
            $table->string('daily_capacity')->nullable();
            $table->string('capacity_label')->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->string('media_type')->default('before_after');
            $table->string('video_url')->nullable();
            $table->string('button_mode')->default('free_trial_and_quote');
            $table->foreignId('linked_page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_categories');
    }
};
