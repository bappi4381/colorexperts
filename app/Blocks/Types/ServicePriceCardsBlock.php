<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Division;
use App\Models\Page;
use App\Services\DivisionContext;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;

class ServicePriceCardsBlock extends Block
{
    public function type(): string
    {
        return 'service_price_cards';
    }

    public function label(): string
    {
        return 'Service price cards';
    }

    public function icon(): string
    {
        return 'heroicon-o-rectangle-group';
    }

    public function description(): string
    {
        return 'Cards for selected service pages — prices and samples come from each page plan.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => 'Pricing',
            'section_title' => 'Simple, transparent pricing',
            'intro_text' => '',
            'page_ids' => [],
            'layout' => 'carousel',
            'max_rows' => 4,
            'show_samples' => true,
            'background' => 'light_gray',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->maxLength(80),
            TextInput::make('section_title')
                ->label('Section title')
                ->maxLength(160),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2),
            Repeater::make('page_ids')
                ->label('Services')
                ->simple(
                    Select::make('page_id')
                        ->label('Service')
                        ->searchable()
                        ->options(fn (Get $get): array => $this->servicePageOptions($get))
                        ->required()
                )
                ->reorderable()
                ->addActionLabel('Add service')
                ->helperText('Published service pages of the current division. Order is preserved. Card data comes from each page plan.'),
            Select::make('layout')
                ->label('Layout')
                ->options([
                    'carousel' => 'Carousel',
                    'grid' => 'Grid',
                ])
                ->required()
                ->default('carousel'),
            TextInput::make('max_rows')
                ->label('Max price rows')
                ->numeric()
                ->minValue(1)
                ->maxValue(20)
                ->default(4)
                ->helperText('Extra rows are hidden behind a “View all prices” link to the service page.'),
            Toggle::make('show_samples')
                ->label('Show before/after samples')
                ->default(true),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.service-price-cards';
    }

    /**
     * @return array<int, string>
     */
    private function servicePageOptions(Get $get): array
    {
        $divisionId = $get('../../division_id')
            ?? $get('../division_id')
            ?? app(DivisionContext::class)->current();

        if ($divisionId instanceof Division) {
            $divisionId = $divisionId->id;
        }

        if (! is_numeric($divisionId)) {
            return [];
        }

        $templates = [
            PageTemplate::ImageService->value,
            PageTemplate::ImageSubService->value,
            PageTemplate::VideoService->value,
            PageTemplate::Service->value,
        ];

        return Page::query()
            ->where('division_id', (int) $divisionId)
            ->where('status', PageStatus::Published)
            ->whereIn('template', $templates)
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }
}
