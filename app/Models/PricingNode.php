<?php

namespace App\Models;

use App\Enums\PricingNodeType;
use App\Models\Concerns\BelongsToDivision;
use App\Services\PricingService;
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

    public function samples(): HasMany
    {
        return $this->hasMany(PricingSample::class, 'pricing_node_id')->orderBy('sort_order');
    }

    /**
     * Lowest starts-from among active visible child plans (groups only).
     */
    public function startsFromRollup(): ?string
    {
        return app(PricingService::class)->startsFromRollup($this);
    }
}
