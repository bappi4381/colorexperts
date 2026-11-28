<?php

namespace App\Models;

use Database\Factories\DivisionFactory;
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
        ];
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
