<?php

namespace App\Models;

use Database\Factories\PricingSampleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PricingSample extends Model implements HasMedia
{
    /** @use HasFactory<PricingSampleFactory> */
    use HasFactory;

    use InteractsWithMedia;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pricing_plan_id',
        'pricing_node_id',
        'caption',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('before')->singleFile();
        $this->addMediaCollection('after')->singleFile();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(PricingNode::class, 'pricing_node_id');
    }

    public function beforeUrl(): ?string
    {
        $url = $this->getFirstMediaUrl('before');

        return $url !== '' ? $url : null;
    }

    public function afterUrl(): ?string
    {
        $url = $this->getFirstMediaUrl('after');

        return $url !== '' ? $url : null;
    }

    public function imageDimensions(string $collection): array
    {
        /** @var Media|null $media */
        $media = $this->getFirstMedia($collection);

        if ($media === null) {
            return ['width' => 800, 'height' => 600];
        }

        return [
            'width' => max(1, (int) ($media->getCustomProperty('width') ?: $media->getCustomProperty('original_width') ?: 800)),
            'height' => max(1, (int) ($media->getCustomProperty('height') ?: $media->getCustomProperty('original_height') ?: 600)),
        ];
    }
}
