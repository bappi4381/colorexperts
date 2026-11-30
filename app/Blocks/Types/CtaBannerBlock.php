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
            'secondary_button_label' => '',
            'secondary_button_url' => '',
            'background_image' => null,
            'text_color' => 'light',
            'background' => 'brand_dark',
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
                ->label('Primary button label')
                ->required()
                ->helperText('Text on the primary button.'),
            TextInput::make('button_url')
                ->label('Primary button URL')
                ->url()
                ->required()
                ->helperText('Where the primary button should go.'),
            TextInput::make('secondary_button_label')
                ->label('Secondary button label')
                ->helperText('Optional second button (outline).'),
            TextInput::make('secondary_button_url')
                ->label('Secondary button URL')
                ->url()
                ->helperText('Where the secondary button should go.'),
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
                ->helperText('Kept for older pages; the accent band uses light text.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.cta-banner';
    }
}
