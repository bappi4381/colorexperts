<?php

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Enums\PricingNodeType;
use App\Enums\PricingStartsFromMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->unique()->constrained('pages')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title_override')->nullable();
            $table->string('header_color')->nullable();
            $table->string('media_type')->default(PricingMediaType::BeforeAfter->value);
            $table->string('video_url')->nullable();
            $table->string('button_mode')->default(PricingButtonMode::FreeTrialAndQuote->value);
            $table->string('starts_from_mode')->default(PricingStartsFromMode::Auto->value);
            $table->decimal('starts_from', 10, 2)->nullable();
            $table->string('unit_label')->nullable();
            $table->string('daily_capacity')->nullable();
            $table->string('capacity_label')->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pricing_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('pricing_nodes')->cascadeOnDelete();
            $table->string('type');
            $table->foreignId('plan_id')->nullable()->constrained('pricing_plans')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['division_id', 'parent_id', 'sort_order']);
        });

        $categoryToPlan = [];

        if (Schema::hasTable('pricing_items') && Schema::hasColumn('pricing_items', 'pricing_category_id')) {
            Schema::rename('pricing_items', 'pricing_items_legacy_d2');
        }

        if (Schema::hasTable('pricing_categories')) {
            $categoryToPlan = $this->migrateLegacyCategories();
        }

        Schema::create('pricing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->constrained('pricing_plans')->cascadeOnDelete();
            $table->string('label');
            $table->decimal('price', 10, 2);
            $table->string('note')->nullable();
            $table->boolean('is_highlighted')->default(false);
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (Schema::hasTable('pricing_items_legacy_d2')) {
            $this->migrateLegacyItems($categoryToPlan);
            Schema::drop('pricing_items_legacy_d2');
        }

        Schema::dropIfExists('pricing_category_division');
        Schema::dropIfExists('pricing_categories');
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_nodes');
        Schema::dropIfExists('pricing_items');
        Schema::dropIfExists('pricing_plans');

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

        Schema::create('pricing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_category_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('price');
            $table->json('features')->nullable();
            $table->boolean('highlight')->default(false);
            $table->foreignId('linked_page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('pricing_category_division', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->unique(['pricing_category_id', 'division_id']);
        });
    }

    /**
     * @return array<int, int>
     */
    private function migrateLegacyCategories(): array
    {
        $categories = DB::table('pricing_categories')->orderBy('id')->get();
        $categoryToPlan = [];

        foreach ($categories as $category) {
            $pageId = $category->linked_page_id ? (int) $category->linked_page_id : null;

            if ($pageId === null) {
                $baseSlug = Str::slug($category->title) ?: 'pricing-'.$category->id;
                $existing = DB::table('pages')->where('slug', $baseSlug)->first();

                if ($existing) {
                    $pageId = (int) $existing->id;
                } else {
                    $pageId = (int) DB::table('pages')->insertGetId([
                        'division_id' => $category->division_id,
                        'title' => $category->title,
                        'slug' => $baseSlug,
                        'template' => PageTemplate::Service->value,
                        'is_home' => false,
                        'blocks' => json_encode([]),
                        'status' => PageStatus::Published->value,
                        'published_at' => now(),
                        'show_in_menu' => true,
                        'sort_order' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $suffix = 1;
            while (DB::table('pricing_plans')->where('page_id', $pageId)->exists()) {
                $pageId = (int) DB::table('pages')->insertGetId([
                    'division_id' => $category->division_id,
                    'title' => $category->title.' Plan',
                    'slug' => Str::slug($category->title).'-plan-'.$category->id.'-'.$suffix,
                    'template' => PageTemplate::Service->value,
                    'is_home' => false,
                    'blocks' => json_encode([]),
                    'status' => PageStatus::Published->value,
                    'published_at' => now(),
                    'show_in_menu' => false,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $suffix++;
            }

            $planId = (int) DB::table('pricing_plans')->insertGetId([
                'page_id' => $pageId,
                'division_id' => $category->division_id,
                'title_override' => $category->title,
                'header_color' => $category->header_color,
                'media_type' => $category->media_type ?: PricingMediaType::BeforeAfter->value,
                'video_url' => $category->video_url,
                'button_mode' => $category->button_mode ?: PricingButtonMode::FreeTrialAndQuote->value,
                'starts_from_mode' => filled($category->starts_from_price)
                    ? PricingStartsFromMode::Manual->value
                    : PricingStartsFromMode::Auto->value,
                'starts_from' => is_numeric($category->starts_from_price) ? $category->starts_from_price : null,
                'unit_label' => $category->unit_label,
                'daily_capacity' => $category->daily_capacity,
                'capacity_label' => $category->capacity_label,
                'discount_percent' => $category->discount_percent,
                'is_featured' => false,
                'is_active' => (bool) $category->is_active,
                'created_at' => $category->created_at ?? now(),
                'updated_at' => $category->updated_at ?? now(),
            ]);

            $categoryToPlan[(int) $category->id] = $planId;

            DB::table('media')
                ->where('model_type', 'App\\Models\\PricingCategory')
                ->where('model_id', $category->id)
                ->update([
                    'model_type' => 'App\\Models\\PricingPlan',
                    'model_id' => $planId,
                ]);

            DB::table('media')
                ->where('model_type', 'App\\Models\\PricingPlan')
                ->where('model_id', $planId)
                ->where('collection_name', 'before_image')
                ->update(['collection_name' => 'before']);

            DB::table('media')
                ->where('model_type', 'App\\Models\\PricingPlan')
                ->where('model_id', $planId)
                ->where('collection_name', 'after_image')
                ->update(['collection_name' => 'after']);

            DB::table('media')
                ->where('model_type', 'App\\Models\\PricingPlan')
                ->where('model_id', $planId)
                ->where('collection_name', 'video_thumbnail')
                ->update(['collection_name' => 'thumbnail']);

            if ($category->division_id) {
                DB::table('pricing_nodes')->insert([
                    'division_id' => $category->division_id,
                    'parent_id' => null,
                    'type' => PricingNodeType::Plan->value,
                    'plan_id' => $planId,
                    'title' => null,
                    'sort_order' => (int) $category->sort_order,
                    'is_active' => (bool) $category->is_active,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('pricing_category_division')) {
            foreach (DB::table('pricing_category_division')->get() as $pivot) {
                $planId = $categoryToPlan[(int) $pivot->pricing_category_id] ?? null;

                if ($planId === null) {
                    continue;
                }

                $exists = DB::table('pricing_nodes')
                    ->where('division_id', $pivot->division_id)
                    ->where('plan_id', $planId)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('pricing_nodes')->insert([
                    'division_id' => $pivot->division_id,
                    'parent_id' => null,
                    'type' => PricingNodeType::Plan->value,
                    'plan_id' => $planId,
                    'title' => null,
                    'sort_order' => 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $categoryToPlan;
    }

    /**
     * @param  array<int, int>  $categoryToPlan
     */
    private function migrateLegacyItems(array $categoryToPlan): void
    {
        foreach (DB::table('pricing_items_legacy_d2')->orderBy('id')->get() as $item) {
            $planId = $categoryToPlan[(int) $item->pricing_category_id] ?? null;

            if ($planId === null) {
                continue;
            }

            $note = null;
            if (isset($item->features) && filled($item->features)) {
                $decoded = json_decode((string) $item->features, true);
                if (is_array($decoded)) {
                    $note = implode(' · ', $decoded);
                }
            }

            DB::table('pricing_items')->insert([
                'pricing_plan_id' => $planId,
                'label' => $item->label,
                'price' => is_numeric($item->price) ? $item->price : 0,
                'note' => $note,
                'is_highlighted' => (bool) ($item->highlight ?? false),
                'page_id' => $item->linked_page_id ?? null,
                'sort_order' => (int) $item->sort_order,
                'created_at' => $item->created_at ?? now(),
                'updated_at' => $item->updated_at ?? now(),
            ]);
        }
    }
};
