<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class FeatureListBlock extends Block
{
    public function type(): string
    {
        return 'feature_list';
    }

    public function label(): string
    {
        return 'Feature list';
    }

    public function icon(): string
    {
        return 'heroicon-o-check-badge';
    }

    public function description(): string
    {
        return 'List of features with icon, title, and short text.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'intro_text' => '',
            'features' => [],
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
                ->helperText('Optional heading above the feature list.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Optional one-line intro under the title.'),
            Repeater::make('features')
                ->label('Features')
                ->helperText('Add each feature as its own row.')
                ->schema([
                    TextInput::make('icon')
                        ->label('Icon')
                        ->helperText('Heroicon name, e.g. heroicon-o-star.'),
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->helperText('Short feature name.'),
                    Textarea::make('text')
                        ->label('Text')
                        ->rows(2)
                        ->helperText('One or two sentences about this feature.'),
                ])
                ->collapsible()
                ->defaultItems(1)
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.feature-list';
    }
}
