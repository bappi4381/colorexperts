<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Models\PricingCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;

class PricingCardsBlock extends Block
{
    public function type(): string
    {
        return 'pricing_cards';
    }

    public function label(): string
    {
        return 'Pricing cards';
    }

    public function icon(): string
    {
        return 'heroicon-o-credit-card';
    }

    public function description(): string
    {
        return 'Pricing category cards from the Pricing library by ID.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            // Stores selection_mode / category IDs / max_count only — never embed full pricing records.
            'section_title' => '',
            'intro_text' => '',
            'selection_mode' => 'all_for_division',
            'pricing_category_ids' => [],
            'max_count' => null,
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the pricing cards.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Short introduction under the title.'),
            Select::make('selection_mode')
                ->label('Selection mode')
                ->options([
                    'all_for_division' => 'All for current division',
                    'selected' => 'Selected categories',
                ])
                ->required()
                ->default('all_for_division')
                ->live()
                ->helperText('Show every category for the page’s division, or pick specific ones by ID.'),
            Select::make('pricing_category_ids')
                ->label('Pricing categories')
                ->multiple()
                ->searchable()
                ->options(fn (): array => PricingCategory::query()
                    ->active()
                    ->orderBy('sort_order')
                    ->orderBy('title')
                    ->pluck('title', 'id')
                    ->all())
                ->helperText('Only category IDs are saved — prices stay in the Pricing library.')
                ->visible(fn (Get $get): bool => $get('selection_mode') === 'selected'),
            TextInput::make('max_count')
                ->label('Maximum count')
                ->numeric()
                ->minValue(1)
                ->maxValue(50)
                ->helperText('Optional. Leave blank to show all matching categories.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.pricing-cards';
    }
}
