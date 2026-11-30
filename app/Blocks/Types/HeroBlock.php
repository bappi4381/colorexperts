<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;

class HeroBlock extends Block
{
    public function type(): string
    {
        return 'hero';
    }

    public function label(): string
    {
        return 'Hero';
    }

    public function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public function description(): string
    {
        return 'Large banner with heading, optional media, and up to two buttons.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'heading' => '',
            'subheading' => '',
            'buttons' => [],
            'stats' => [],
            'background_type' => 'image',
            'background_image' => null,
            'background_video' => null,
            'poster_image' => null,
            'overlay' => true,
            'overlay_opacity' => 40,
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Heading')
                ->required()
                ->helperText('Main headline shown over the hero.'),
            TextInput::make('subheading')
                ->label('Subheading')
                ->helperText('Short supporting line under the heading.'),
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
            Repeater::make('stats')
                ->label('Stats')
                ->helperText('Optional highlights under the buttons, e.g. 30+ years of experience.')
                ->schema([
                    TextInput::make('value')
                        ->label('Value')
                        ->required()
                        ->helperText('The large figure, e.g. 30+ or 24/7.'),
                    TextInput::make('label')
                        ->label('Label')
                        ->helperText('Short text after the value.'),
                ])
                ->collapsible()
                ->defaultItems(0)
                ->columnSpanFull(),
            Select::make('background_type')
                ->label('Background type')
                ->options([
                    'image' => 'Image',
                    'video' => 'Video',
                ])
                ->required()
                ->default('image')
                ->live()
                ->helperText('Choose either an image or a video background.'),
            FileUpload::make('background_image')
                ->label('Background image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->helperText('Full-width image behind the text.')
                ->visible(fn (Get $get): bool => $get('background_type') !== 'video'),
            FileUpload::make('background_video')
                ->label('Background video')
                ->acceptedFileTypes(['video/mp4', 'video/webm'])
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->helperText('Short looping MP4 video behind the text.')
                ->visible(fn (Get $get): bool => $get('background_type') === 'video'),
            FileUpload::make('poster_image')
                ->label('Poster image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->helperText('Optional still image shown before the video plays.')
                ->visible(fn (Get $get): bool => $get('background_type') === 'video'),
            Toggle::make('overlay')
                ->label('Dark overlay')
                ->helperText('Adds a dark layer so text stays readable.')
                ->live()
                ->default(true),
            TextInput::make('overlay_opacity')
                ->label('Overlay opacity')
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->suffix('%')
                ->helperText('How strong the overlay is (0–100).')
                ->visible(fn (Get $get): bool => (bool) $get('overlay'))
                ->default(40),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.hero';
    }
}
