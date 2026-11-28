<?php

namespace App\Models;

use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Models\Concerns\BelongsToDivision;
use Database\Factories\PricingCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class PricingCategory extends Model implements HasMedia
{
    /** @use HasFactory<PricingCategoryFactory> */
    use BelongsToDivision;

    use HasFactory;
    use InteractsWithMedia;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'header_color',
        'division_id',
        'starts_from_price',
        'unit_label',
        'daily_capacity',
        'capacity_label',
        'discount_percent',
        'media_type',
        'video_url',
        'button_mode',
        'linked_page_id',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'media_type' => PricingMediaType::class,
            'button_mode' => PricingButtonMode::class,
            'discount_percent' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('before_image')->singleFile();
        $this->addMediaCollection('after_image')->singleFile();
        $this->addMediaCollection('video_thumbnail')->singleFile();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PricingItem::class)->orderBy('sort_order');
    }

    public function linkedPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'linked_page_id');
    }

    public function alsoShowOnDivisions(): BelongsToMany
    {
        return $this->belongsToMany(Division::class, 'pricing_category_division');
    }

    /**
     * Categories owned by the division or cross-listed for display on it.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForDivisionDisplay(Builder $query, Division|int $division): Builder
    {
        $divisionId = $division instanceof Division ? $division->id : $division;

        return $query->where(function (Builder $builder) use ($divisionId): void {
            $builder->where('division_id', $divisionId)
                ->orWhereHas('alsoShowOnDivisions', function (Builder $relation) use ($divisionId): void {
                    $relation->where('divisions.id', $divisionId);
                });
        });
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
