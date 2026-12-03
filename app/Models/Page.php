<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Concerns\BelongsToDivision;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Page extends Model implements HasMedia
{
    /** @use HasFactory<PageFactory> */
    use BelongsToDivision;

    use HasFactory;
    use HasSlug;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'division_id',
        'parent_id',
        'title',
        'slug',
        'template',
        'is_home',
        'blocks',
        'excerpt',
        'status',
        'published_at',
        'show_in_menu',
        'sort_order',
        'meta_title',
        'meta_description',
        'canonical_url',
        'robots',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'is_home' => 'boolean',
            'blocks' => 'array',
            'published_at' => 'datetime',
            'show_in_menu' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Unknown legacy values fall back to Content so front rendering never 500s.
     *
     * @return Attribute<PageTemplate, PageTemplate|string|null>
     */
    protected function template(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value): PageTemplate {
                if ($value instanceof PageTemplate) {
                    return $value;
                }

                return PageTemplate::tryFrom((string) $value) ?? PageTemplate::Content;
            },
            set: function (mixed $value): ?string {
                if ($value instanceof PageTemplate) {
                    return $value->value;
                }

                if ($value === null || $value === '') {
                    return PageTemplate::Content->value;
                }

                return (string) $value;
            },
        );
    }

    public function resolvedTemplate(): PageTemplate
    {
        return $this->template;
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->preventOverwrite()
            ->doNotGenerateSlugsOnUpdate();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image')->singleFile();
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function pricingPlan(): HasOne
    {
        return $this->hasOne(PricingPlan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Public front URL for this page (home pages use the division root, not /{slug}).
     */
    public function publicUrl(): string
    {
        if ($this->is_home) {
            $prefix = $this->division?->url_prefix;

            if (blank($prefix)) {
                return '/';
            }

            return '/'.ltrim((string) $prefix, '/');
        }

        return '/'.$this->slug.'/';
    }

    /**
     * Breadcrumb crumbs for service / sub-service templates (Home → ancestors → current).
     *
     * @return list<array{title: string, url: string|null}>
     */
    public function breadcrumbTrail(): array
    {
        $this->loadMissing('division');

        $homeUrl = '/';
        $homeTitle = 'Home';

        if ($this->division) {
            $prefix = $this->division->url_prefix;
            $homeUrl = blank($prefix) ? '/' : '/'.ltrim((string) $prefix, '/');
            $homeTitle = $this->division->name;
        }

        $trail = [
            [
                'title' => $homeTitle,
                'url' => $homeUrl,
            ],
        ];

        $ancestors = [];
        $parent = $this->relationLoaded('parent') ? $this->parent : $this->parent()->first();
        $guard = 0;

        while ($parent !== null && $guard < 50) {
            $ancestors[] = $parent;
            $parent = $parent->relationLoaded('parent') ? $parent->parent : $parent->parent()->first();
            $guard++;
        }

        foreach (array_reverse($ancestors) as $ancestor) {
            $trail[] = [
                'title' => $ancestor->title,
                'url' => $ancestor->publicUrl(),
            ];
        }

        $trail[] = [
            'title' => $this->title,
            'url' => null,
        ];

        return $trail;
    }

    /**
     * Published sibling pages under the same parent (excludes this page).
     *
     * @return EloquentCollection<int, Page>
     */
    public function siblingServices(): EloquentCollection
    {
        if ($this->parent_id === null) {
            return new EloquentCollection;
        }

        return static::query()
            ->where('parent_id', $this->parent_id)
            ->whereKeyNot($this->id)
            ->where('status', PageStatus::Published)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    protected static function booted(): void
    {
        static::creating(function (Page $page): void {
            $userId = auth()->id();

            if ($userId && blank($page->created_by)) {
                $page->created_by = $userId;
            }

            if ($userId && blank($page->updated_by)) {
                $page->updated_by = $userId;
            }
        });

        static::updating(function (Page $page): void {
            $userId = auth()->id();

            if ($userId) {
                $page->updated_by = $userId;
            }
        });
    }

    public function depth(): int
    {
        $depth = 0;
        $parentId = $this->parent_id;
        $guard = 0;

        while ($parentId !== null && $guard < 50) {
            $depth++;
            $parentId = static::query()->whereKey($parentId)->value('parent_id');
            $guard++;
        }

        return $depth;
    }

    public function indentedTitle(): string
    {
        $prefix = $this->depth() > 0 ? str_repeat('— ', $this->depth()) : '';

        return $prefix.$this->title;
    }

    public function containsPlaceholderMarker(): bool
    {
        $marker = '[Replace in admin]';
        $candidates = [
            (string) $this->title,
            (string) ($this->excerpt ?? ''),
            (string) ($this->meta_title ?? ''),
            (string) ($this->meta_description ?? ''),
            json_encode($this->blocks ?? [], JSON_UNESCAPED_UNICODE) ?: '',
        ];

        foreach ($candidates as $text) {
            if (str_contains($text, $marker)) {
                return true;
            }
        }

        return false;
    }

    public function shouldNoindex(): bool
    {
        if (filled($this->robots) && str_contains((string) $this->robots, 'noindex')) {
            return true;
        }

        return $this->containsPlaceholderMarker();
    }

    public function resolvedRobots(): ?string
    {
        if ($this->shouldNoindex()) {
            return 'noindex,follow';
        }

        return filled($this->robots) ? (string) $this->robots : null;
    }
}
