<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\PricingButtonMode;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingMediaType;
use App\Enums\PricingStartsFromMode;
use App\Models\Concerns\BelongsToDivision;
use Database\Factories\PricingPlanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class PricingPlan extends Model implements HasMedia
{
    /** @use HasFactory<PricingPlanFactory> */
    use BelongsToDivision;

    use HasFactory;
    use InteractsWithMedia;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'page_id',
        'division_id',
        'title_override',
        'header_color',
        'media_type',
        'video_url',
        'button_mode',
        'starts_from_mode',
        'starts_from',
        'unit_label',
        'daily_capacity',
        'capacity_label',
        'discount_percent',
        'is_featured',
        'is_active',
        'display_style',
        'factors',
        'factors_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'media_type' => PricingMediaType::class,
            'button_mode' => PricingButtonMode::class,
            'starts_from_mode' => PricingStartsFromMode::class,
            'display_style' => PricingDisplayStyle::class,
            'starts_from' => 'decimal:2',
            'discount_percent' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'factors' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('thumbnail')->singleFile();
    }

    public function samples(): HasMany
    {
        return $this->hasMany(PricingSample::class)->orderBy('sort_order');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PricingItem::class)->orderBy('sort_order');
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(PricingTier::class)->orderBy('sort_order');
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(PricingNode::class, 'plan_id');
    }

    public function usesTiers(): bool
    {
        return $this->display_style === PricingDisplayStyle::Tiers;
    }

    /**
     * Signature of tier prices for comparing whether plans share the same matrix.
     */
    public function tierPriceSignature(): string
    {
        $tiers = $this->relationLoaded('tiers') ? $this->tiers : $this->tiers()->get();

        return $tiers
            ->sortBy('sort_order')
            ->map(fn (PricingTier $tier): string => strtolower($tier->name).':'.$tier->price.':'.($tier->unit ?? ''))
            ->implode('|');
    }

    public function title(): string
    {
        return filled($this->title_override)
            ? (string) $this->title_override
            : (string) ($this->page?->title ?? 'Untitled plan');
    }

    public function startsFrom(): ?string
    {
        if ($this->starts_from_mode === PricingStartsFromMode::Manual) {
            return $this->starts_from !== null ? (string) $this->starts_from : null;
        }

        $min = $this->relationLoaded('items')
            ? $this->items->min('price')
            : $this->items()->min('price');

        return $min !== null ? (string) $min : null;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Visible when active and linked page is published.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->active()->whereHas('page', function (Builder $page): void {
            $page->where('status', PageStatus::Published);
        });
    }
}
