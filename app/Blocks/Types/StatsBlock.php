<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

class StatsBlock extends Block
{
    public function type(): string
    {
        return 'stats';
    }

    public function label(): string
    {
        return 'Why choose us';
    }

    public function icon(): string
    {
        return 'heroicon-o-chart-bar';
    }

    public function description(): string
    {
        return 'Highlight reasons to choose us with icons and short stats.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'intro_text' => '',
            'items' => [],
            'cta_label' => null,
            'cta_url' => null,
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the stats, e.g. Why choose us.'),
            TextInput::make('intro_text')
                ->label('Intro text')
                ->helperText('Optional one-line intro under the title.'),
            Repeater::make('items')
                ->label('Items')
                ->helperText('Add each highlight as its own row.')
                ->schema([
                    FileUpload::make('icon_image')
                        ->label('Icon image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('Small icon shown with this highlight.'),
                    TextInput::make('big_text')
                        ->label('Big text')
                        ->required()
                        ->helperText('The large number or short phrase, e.g. 500+ or 24/7.'),
                    TextInput::make('small_text')
                        ->label('Small text')
                        ->helperText('Short label under the big text.'),
                ])
                ->collapsible()
                ->defaultItems(3)
                ->columnSpanFull(),
            TextInput::make('cta_label')
                ->label('CTA label')
                ->helperText('Optional button text under the stats.'),
            TextInput::make('cta_url')
                ->label('CTA URL')
                ->url()
                ->helperText('Where the optional button should go.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.stats';
    }
}
