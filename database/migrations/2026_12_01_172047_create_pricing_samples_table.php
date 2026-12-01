<?php

use App\Models\PricingPlan;
use App\Models\PricingSample;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('pricing_node_id')->nullable()->constrained('pricing_nodes')->cascadeOnDelete();
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['pricing_plan_id', 'sort_order']);
            $table->index(['pricing_node_id', 'sort_order']);
        });

        if (! Schema::hasTable('pricing_plans')) {
            return;
        }

        PricingPlan::query()->with('media')->each(function (PricingPlan $plan): void {
            $before = $plan->getFirstMedia('before');
            $after = $plan->getFirstMedia('after');

            if ($before === null && $after === null) {
                return;
            }

            $sample = PricingSample::query()->create([
                'pricing_plan_id' => $plan->id,
                'pricing_node_id' => null,
                'caption' => null,
                'sort_order' => 0,
            ]);

            if ($before !== null) {
                $before->copy($sample, 'before');
            }

            if ($after !== null) {
                $after->copy($sample, 'after');
            }

            $plan->clearMediaCollection('before');
            $plan->clearMediaCollection('after');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_samples');
    }
};
