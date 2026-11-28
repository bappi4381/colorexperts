<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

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
        return 'Legacy inline pricing package. Prefer Pricing cards for home pages.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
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
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->helperText('Name of this pricing package or section.'),
            TextInput::make('starting_price')
                ->label('Starting price')
                ->helperText('Headline price, e.g. $99.'),
            TextInput::make('unit')
                ->label('Unit')
                ->helperText('What the price is for, e.g. per image or per hour.'),
            Repeater::make('items')
                ->label('Price rows')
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
