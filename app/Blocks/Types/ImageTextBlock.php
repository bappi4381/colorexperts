<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ImageTextBlock extends Block
{
    public function type(): string
    {
        return 'image_text';
    }

    public function label(): string
    {
        return 'Image + text';
    }

    public function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public function description(): string
    {
        return 'Image beside rich text, with an optional button.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'image' => null,
            'text' => '',
            'side' => 'left',
            'button_label' => null,
            'button_url' => null,
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the section.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the image and text.'),
            FileUpload::make('image')
                ->label('Image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->required()
                ->helperText('Upload the image shown next to the text.'),
            RichEditor::make('text')
                ->label('Text')
                ->required()
                ->helperText('Copy that appears beside the image.')
                ->columnSpanFull(),
            Select::make('side')
                ->label('Image side')
                ->options([
                    'left' => 'Left',
                    'right' => 'Right',
                ])
                ->required()
                ->default('left')
                ->helperText('Which side the image sits on.'),
            TextInput::make('button_label')
                ->label('Button label')
                ->helperText('Optional. Leave blank to hide the button.'),
            TextInput::make('button_url')
                ->label('Button URL')
                ->url()
                ->helperText('Link for the optional button.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.image-text';
    }
}
