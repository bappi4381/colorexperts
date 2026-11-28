<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class FeatureShowcaseBlock extends Block
{
    public function type(): string
    {
        return 'feature_showcase';
    }

    public function label(): string
    {
        return 'Feature showcase';
    }

    public function icon(): string
    {
        return 'heroicon-o-sparkles';
    }

    public function description(): string
    {
        return 'Before/after feature rows with heading, intro, and optional buttons.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'heading' => '',
            'intro_text' => '',
            'buttons' => [],
            'items' => [],
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Heading')
                ->helperText('Main title for this showcase section.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Short introduction under the heading.'),
            Repeater::make('buttons')
                ->label('Buttons')
                ->helperText('Add up to two call-to-action buttons.')
                ->maxItems(2)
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
            Repeater::make('items')
                ->label('Showcase items')
                ->helperText('Each row can show before/after images with a title and description.')
                ->schema([
                    FileUpload::make('before_image')
                        ->label('Before image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('Optional “before” image.'),
                    FileUpload::make('after_image')
                        ->label('After image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('Optional “after” image.'),
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->helperText('Short feature name.'),
                    Textarea::make('description')
                        ->label('Description')
                        ->rows(2)
                        ->helperText('One or two sentences about this feature.'),
                    TextInput::make('link')
                        ->label('Link')
                        ->url()
                        ->helperText('Optional link for this item.'),
                ])
                ->collapsible()
                ->defaultItems(1)
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.feature-showcase';
    }
}
