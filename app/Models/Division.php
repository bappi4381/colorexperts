<?php

namespace App\Models;

use Database\Factories\DivisionFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
        'cta_label',
        'cta_url',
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
        return filled($this->cta_label) ? (string) $this->cta_label : 'Get a Quote';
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
