<?php

namespace App\Models;

use Database\Factories\DivisionFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Division extends Model implements HasMedia
{
    /** @use HasFactory<DivisionFactory> */
    use HasFactory;

    use InteractsWithMedia;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'url_prefix',
        'tagline',
        'accent_color',
        'is_default',
        'is_active',
        'sort_order',
        'has_quote',
        'has_payment',
        'has_upload',
        'cta_label',
        'cta_url',
        'pricing_page_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'has_quote' => 'boolean',
            'has_payment' => 'boolean',
            'has_upload' => 'boolean',
        ];
    }

    /**
     * Active divisions for front navigation / footer, ordered by sort_order.
     *
     * @return Collection<int, static>
     */
    public static function navigation(): Collection
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function homeUrl(): string
    {
        if (blank($this->url_prefix)) {
            return url('/');
        }

        return url('/'.$this->url_prefix);
    }

    public function isActiveDivision(?self $current): bool
    {
        if ($current === null) {
            return false;
        }

        return ($this->url_prefix ?? null) === ($current->url_prefix ?? null);
    }

    public function primaryCtaLabel(): string
    {
        if (filled($this->cta_label)) {
            return (string) $this->cta_label;
        }

        return $this->isIt() ? 'Talk to us' : 'Get a quote';
    }

    /**
     * Division tagline for the navbar logo block.
     */
    public function navTagline(): string
    {
        if (filled($this->tagline)) {
            return (string) $this->tagline;
        }

        return match ($this->slug) {
            'video' => 'Video production division',
            'it' => 'IT solutions division',
            default => 'Image editing division',
        };
    }

    /**
     * CSS custom properties for navbar tint (no hex in Blade).
     *
     * @return array{--nav-tint-bg: string, --nav-tint-fg: string}
     */
    public function navTintCssVariables(): array
    {
        $accent = filled($this->accent_color) ? (string) $this->accent_color : '#2563EB';

        return [
            '--nav-tint-fg' => $accent,
            '--nav-tint-bg' => 'color-mix(in srgb, '.$accent.' 12%, white)',
        ];
    }

    /**
     * Inline style string for the navbar root element.
     */
    public function navThemeStyle(): string
    {
        $vars = $this->navTintCssVariables();

        return collect($vars)
            ->map(fn (string $value, string $name): string => $name.': '.$value)
            ->implode('; ');
    }

    public function pricingPageUrl(): ?string
    {
        $page = $this->pricingPage;

        if ($page === null) {
            return null;
        }

        return $page->publicUrl();
    }

    public function primaryCtaUrl(): string
    {
        if (filled($this->cta_url)) {
            return (string) $this->cta_url;
        }

        if (! $this->has_quote) {
            return blank($this->url_prefix) ? '/contact' : '/'.$this->url_prefix.'/contact';
        }

        return blank($this->url_prefix) ? '/get-a-quote' : '/'.$this->url_prefix.'/get-a-quote';
    }

    public function blogUrl(?string $postSlug = null): string
    {
        $base = blank($this->url_prefix) ? '/blog' : '/'.$this->url_prefix.'/blog';

        if (filled($postSlug)) {
            return $base.'/'.$postSlug;
        }

        return $base;
    }

    public function portfolioUrl(?string $filterSlug = null): string
    {
        $base = blank($this->url_prefix) ? '/portfolio' : '/'.$this->url_prefix.'/portfolio';

        if (filled($filterSlug)) {
            return $base.'?division='.$filterSlug;
        }

        return $base;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('sticky_logo')->singleFile();
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function pricingPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'pricing_page_id');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_divisions');
    }

    public function isImage(): bool
    {
        return $this->slug === 'image';
    }

    public function isVideo(): bool
    {
        return $this->slug === 'video';
    }

    public function isIt(): bool
    {
        return $this->slug === 'it';
    }

    public static function image(): ?self
    {
        return static::query()->where('slug', 'image')->first();
    }

    public static function video(): ?self
    {
        return static::query()->where('slug', 'video')->first();
    }

    public static function it(): ?self
    {
        return static::query()->where('slug', 'it')->first();
    }
}
