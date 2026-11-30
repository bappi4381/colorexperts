<?php

namespace App\Models;

use App\Enums\PricingNodeType;
use App\Models\Concerns\BelongsToDivision;
use Database\Factories\PricingNodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PricingNode extends Model
{
    public const MAX_DEPTH = 2;

    /** @use HasFactory<PricingNodeFactory> */
    use BelongsToDivision;

    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'division_id',
        'parent_id',
        'type',
        'plan_id',
        'title',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PricingNodeType::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'plan_id');
    }

    public function isGroup(): bool
    {
        return $this->type === PricingNodeType::Group;
    }

    public function isPlan(): bool
    {
        return $this->type === PricingNodeType::Plan;
    }

    /**
     * Lowest starts-from among active visible child plans (groups only).
     */
    public function startsFromRollup(): ?string
    {
        if (! $this->isGroup()) {
            return $this->plan?->startsFrom();
        }

        $plans = $this->relationLoaded('children')
            ? $this->children
            : $this->children()->with('plan.items')->get();

        $prices = $plans
            ->filter(fn (self $node): bool => $node->is_active && $node->isPlan() && $node->plan)
            ->map(fn (self $node): ?string => $node->plan?->startsFrom())
            ->filter()
            ->map(fn (string $price): float => (float) $price);

        if ($prices->isEmpty()) {
            return null;
        }

        return number_format($prices->min(), 2, '.', '');
    }
}
