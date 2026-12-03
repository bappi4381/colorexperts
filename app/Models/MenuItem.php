<?php

namespace App\Models;

use App\Enums\MenuItemType;
use App\Enums\PageStatus;
use App\Services\PricingService;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    public const MAX_DEPTH = 3;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'menu_id',
        'parent_id',
        'type',
        'page_id',
        'title',
        'url',
        'icon',
        'badge',
        'target',
        'show_from_price_badge',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MenuItemType::class,
            'show_from_price_badge' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function isMegaItem(): bool
    {
        return $this->type === MenuItemType::Mega;
    }

    public function isGroupItem(): bool
    {
        return $this->type === MenuItemType::Group;
    }

    /**
     * Alias for show_from_price_badge (no second column).
     */
    public function showPrice(): bool
    {
        return (bool) $this->show_from_price_badge;
    }

    /**
     * Computed from-price for page menu items when the badge toggle is on.
     */
    public function fromPriceBadge(): ?string
    {
        if (! $this->showPrice() || $this->type !== MenuItemType::Page || blank($this->page_id)) {
            return null;
        }

        return app(PricingService::class)->fromPriceForPage((int) $this->page_id);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function resolvedTitle(): ?string
    {
        if (filled($this->title)) {
            return $this->title;
        }

        if ($this->type === MenuItemType::Page) {
            return $this->page?->title;
        }

        return null;
    }

    public function resolvedUrl(): ?string
    {
        if ($this->type === MenuItemType::Page) {
            return $this->resolvePageUrl();
        }

        if ($this->type === MenuItemType::Link) {
            return $this->url;
        }

        if (in_array($this->type, [MenuItemType::Mega, MenuItemType::Group], true)) {
            if (filled($this->url)) {
                return $this->url;
            }

            if (filled($this->page_id) && $this->relationLoaded('page')) {
                return $this->page?->publicUrl();
            }

            if (filled($this->page_id)) {
                return $this->page()->first()?->publicUrl();
            }
        }

        return null;
    }

    public function level(): int
    {
        $level = 1;
        $parentId = $this->parent_id;
        $guard = 0;

        while ($parentId !== null && $guard < 50) {
            $level++;
            $parentId = static::query()->whereKey($parentId)->value('parent_id');
            $guard++;
        }

        return $level;
    }

    /**
     * @return array{missing_page: bool, unpublished: bool, soft_deleted: bool}
     */
    public function warningFlags(): array
    {
        if ($this->type !== MenuItemType::Page) {
            return [
                'missing_page' => false,
                'unpublished' => false,
                'soft_deleted' => false,
            ];
        }

        $page = $this->relationLoaded('page')
            ? $this->page
            : Page::withTrashed()->find($this->page_id);

        if ($page === null) {
            return [
                'missing_page' => true,
                'unpublished' => false,
                'soft_deleted' => false,
            ];
        }

        return [
            'missing_page' => false,
            'unpublished' => $page->status !== PageStatus::Published,
            'soft_deleted' => $page->trashed(),
        ];
    }

    public function hasWarnings(): bool
    {
        $flags = $this->warningFlags();

        return $flags['missing_page'] || $flags['unpublished'] || $flags['soft_deleted'];
    }

    private function resolvePageUrl(): ?string
    {
        $page = $this->page;

        if ($page === null) {
            return null;
        }

        return $page->publicUrl();
    }
}
