<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class BeforeAfterBlock extends Block
{
    public function type(): string
    {
        return 'before_after';
    }

    public function label(): string
    {
        return 'Before / after';
    }

    public function icon(): string
    {
        return 'heroicon-o-arrows-right-left';
    }

    public function description(): string
    {
        return 'Side-by-side before and after images with a caption.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'title' => '',
            'before_image' => null,
            'after_image' => null,
            'caption' => null,
            'link' => null,
            'display_style' => 'side_by_side',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('title')
                ->label('Title')
                ->helperText('Optional heading under the comparison.'),
            FileUpload::make('before_image')
                ->label('Before image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->required()
                ->helperText('The “before” photo.'),
            FileUpload::make('after_image')
                ->label('After image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->required()
                ->helperText('The “after” photo.'),
            TextInput::make('caption')
                ->label('Caption')
                ->helperText('Short note under the comparison.'),
            TextInput::make('link')
                ->label('Service link')
                ->url()
                ->helperText('Optional “View service” URL.'),
            Select::make('display_style')
                ->label('Image layout')
                ->options([
                    'side_by_side' => 'Side by side (default)',
                    'slider' => 'Draggable slider',
                ])
                ->required()
                ->default('side_by_side'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.before-after';
    }
}
