<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class CtaBannerBlock extends Block
{
    public function type(): string
    {
        return 'cta_banner';
    }

    public function label(): string
    {
        return 'CTA banner';
    }

    public function icon(): string
    {
        return 'heroicon-o-megaphone';
    }

    public function description(): string
    {
        return 'Call-to-action banner with heading, text, and button.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'heading' => '',
            'subheading' => '',
            'button_label' => '',
            'button_url' => '',
            'background_image' => null,
            'text_color' => 'light',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Heading')
                ->required()
                ->helperText('Main call-to-action headline.'),
            TextInput::make('subheading')
                ->label('Subheading')
                ->helperText('Short supporting message.'),
            TextInput::make('button_label')
                ->label('Button label')
                ->required()
                ->helperText('Text on the button.'),
            TextInput::make('button_url')
                ->label('Button URL')
                ->url()
                ->required()
                ->helperText('Where the button should go.'),
            FileUpload::make('background_image')
                ->label('Background image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->helperText('Optional image behind the banner.'),
            Select::make('text_color')
                ->label('Text color')
                ->options([
                    'light' => 'Light',
                    'dark' => 'Dark',
                ])
                ->required()
                ->default('light')
                ->helperText('Choose light text on dark backgrounds, or dark text on light ones.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.cta-banner';
    }
}
