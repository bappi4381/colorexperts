<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Models\PricingPlan;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;

class PricingTableBlock extends Block
{
    public function type(): string
    {
        return 'pricing_table';
    }

    public function label(): string
    {
        return 'Pricing table';
    }

    public function icon(): string
    {
        return 'heroicon-o-currency-dollar';
    }

    public function description(): string
    {
        return 'Legacy inline table, or plan rows loaded from the Pricing builder via PricingService.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'source' => 'inline',
            'pricing_plan_ids' => [],
            'group_node_id' => null,
            'title' => '',
            'starting_price' => '',
            'unit' => '',
            'items' => [],
            'buttons' => [],
        ]);
    }

    public function schema(): array
    {
        return [
            Select::make('source')
                ->label('Source')
                ->options([
                    'inline' => 'Inline rows (legacy)',
                    'picked' => 'Picked plans',
                    'division_tree' => 'Division Pricing Builder tree',
                ])
                ->default('inline')
                ->live()
                ->helperText('When not inline, prices always come from the Pricing library.'),
            Select::make('pricing_plan_ids')
                ->label('Plans')
                ->multiple()
                ->searchable()
                ->options(fn (): array => PricingPlan::query()
                    ->with('page')
                    ->orderBy('id')
                    ->get()
                    ->mapWithKeys(fn (PricingPlan $plan): array => [$plan->id => $plan->title()])
                    ->all())
                ->visible(fn (Get $get): bool => $get('source') === 'picked'),
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->visible(fn (Get $get): bool => $get('source') === 'inline')
                ->helperText('Name of this pricing package or section.'),
            TextInput::make('starting_price')
                ->label('Starting price')
                ->visible(fn (Get $get): bool => $get('source') === 'inline')
                ->helperText('Headline price, e.g. $99.'),
            TextInput::make('unit')
                ->label('Unit')
                ->visible(fn (Get $get): bool => $get('source') === 'inline')
                ->helperText('What the price is for, e.g. per image or per hour.'),
            Repeater::make('items')
                ->label('Price rows')
                ->visible(fn (Get $get): bool => $get('source') === 'inline')
                ->helperText('Optional line items under the package.')
                ->schema([
                    TextInput::make('label')
                        ->label('Label')
                        ->required()
                        ->helperText('What this line covers.'),
                    TextInput::make('price')
                        ->label('Price')
                        ->required()
                        ->helperText('Price for this line.'),
                    Toggle::make('highlight')
                        ->label('Highlight')
                        ->helperText('Mark this row as featured.')
                        ->default(false),
                ])
                ->collapsible()
                ->defaultItems(0),
            Repeater::make('buttons')
                ->label('Buttons')
                ->helperText('Call-to-action buttons under the table.')
                ->schema([
                    TextInput::make('label')
                        ->label('Button label')
                        ->required()
                        ->helperText('Text on the button.'),
                    TextInput::make('url')
                        ->label('Button URL')
                        ->url()
                        ->required()
                        ->helperText('Where the button should go.'),
                ])
                ->collapsible()
                ->defaultItems(0),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.pricing-table';
    }
}
