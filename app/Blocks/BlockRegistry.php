<?php

namespace App\Blocks;

use App\Blocks\Types\BeforeAfterBlock;
use App\Blocks\Types\BeforeAfterGridBlock;
use App\Blocks\Types\ClientsLogosBlock;
use App\Blocks\Types\CtaBannerBlock;
use App\Blocks\Types\FaqBlock;
use App\Blocks\Types\FeatureListBlock;
use App\Blocks\Types\FeatureShowcaseBlock;
use App\Blocks\Types\GalleryBlock;
use App\Blocks\Types\HeroBlock;
use App\Blocks\Types\HtmlBlock;
use App\Blocks\Types\ImageTextBlock;
use App\Blocks\Types\LatestPostsBlock;
use App\Blocks\Types\PricingCardsBlock;
use App\Blocks\Types\PricingTableBlock;
use App\Blocks\Types\QuoteFormBlock;
use App\Blocks\Types\RichTextBlock;
use App\Blocks\Types\ServicePriceCardsBlock;
use App\Blocks\Types\ServicesGridBlock;
use App\Blocks\Types\StatsBlock;
use App\Blocks\Types\StepsBlock;
use App\Blocks\Types\TestimonialsBlock;
use App\Blocks\Types\VideoEmbedBlock;
use App\Enums\PageTemplate;
use App\Models\Division;
use Filament\Forms\Components\Builder\Block as FilamentBlock;
use InvalidArgumentException;

class BlockRegistry
{
    /**
     * @var array<string, Block>
     */
    private array $blocks = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    public function register(Block $block): void
    {
        $this->blocks[$block->type()] = $block;
    }

    /**
     * @return array<string, Block>
     */
    public function all(): array
    {
        return $this->blocks;
    }

    public function get(string $type): Block
    {
        if (! isset($this->blocks[$type])) {
            throw new InvalidArgumentException("Unknown block type [{$type}].");
        }

        return $this->blocks[$type];
    }

    /**
     * @param  list<string>|null  $allowedTypes
     * @return list<FilamentBlock>
     */
    public function filamentBuilderBlocks(?array $allowedTypes = null, ?Division $division = null): array
    {
        $blocked = ($division?->isIt() ?? false) ? PageTemplate::itBlockedBlocks() : [];

        return collect($this->blocks)
            ->when(
                $allowedTypes !== null,
                fn ($blocks) => $blocks->filter(
                    fn (Block $block): bool => in_array($block->type(), $allowedTypes, true)
                )
            )
            ->reject(fn (Block $block): bool => in_array($block->type(), $blocked, true))
            ->map(fn (Block $block): FilamentBlock => FilamentBlock::make($block->type())
                ->label(fn (?array $state): string => $block->label())
                ->icon($block->icon())
                ->schema($block->schema()))
            ->values()
            ->all();
    }

    private function registerDefaults(): void
    {
        $this->register(new HeroBlock);
        $this->register(new RichTextBlock);
        $this->register(new ImageTextBlock);
        $this->register(new BeforeAfterBlock);
        $this->register(new BeforeAfterGridBlock);
        $this->register(new GalleryBlock);
        $this->register(new VideoEmbedBlock);
        $this->register(new FeatureListBlock);
        $this->register(new StatsBlock);
        $this->register(new StepsBlock);
        $this->register(new PricingTableBlock);
        $this->register(new FaqBlock);
        $this->register(new TestimonialsBlock);
        $this->register(new ClientsLogosBlock);
        $this->register(new ServicesGridBlock);
        $this->register(new CtaBannerBlock);
        $this->register(new HtmlBlock);
        $this->register(new FeatureShowcaseBlock);
        $this->register(new PricingCardsBlock);
        $this->register(new ServicePriceCardsBlock);
        $this->register(new LatestPostsBlock);
        $this->register(new QuoteFormBlock);
    }
}
