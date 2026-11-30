<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Enums\PageStatus;
use App\Models\Page;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;

class BeforeAfterGridBlock extends Block
{
    public function type(): string
    {
        return 'before_after_grid';
    }

    public function label(): string
    {
        return 'Before / after grid';
    }

    public function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public function description(): string
    {
        return 'Grid of before/after sample cards with optional service links.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'intro_text' => '',
            'display_style' => 'side_by_side',
            'items' => [],
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title, e.g. Samples.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the grid.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('One-line intro under the title.'),
            Select::make('display_style')
                ->label('Image layout')
                ->options([
                    'side_by_side' => 'Side by side (default)',
                    'slider' => 'Draggable slider',
                ])
                ->required()
                ->default('side_by_side')
                ->helperText('Side by side matches the design demo. Slider is optional.'),
            Repeater::make('items')
                ->label('Samples')
                ->helperText('Each card shows a before/after pair and optional service link.')
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->helperText('Shown under the images.'),
                    FileUpload::make('before_image')
                        ->label('Before image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('The “before” photo.'),
                    FileUpload::make('after_image')
                        ->label('After image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('The “after” photo.'),
                    TextInput::make('caption')
                        ->label('Caption')
                        ->helperText('Optional note under the title.'),
                    Select::make('link_mode')
                        ->label('Link mode')
                        ->options([
                            'url' => 'Custom URL',
                            'page' => 'Page',
                            'none' => 'No link',
                        ])
                        ->required()
                        ->default('url')
                        ->live(),
                    TextInput::make('link')
                        ->label('Link URL')
                        ->url()
                        ->helperText('Where “View service” goes.')
                        ->visible(fn (Get $get): bool => $get('link_mode') === 'url'),
                    Select::make('page_id')
                        ->label('Page')
                        ->searchable()
                        ->options(fn (): array => Page::query()
                            ->where('status', PageStatus::Published)
                            ->orderBy('title')
                            ->pluck('title', 'id')
                            ->all())
                        ->visible(fn (Get $get): bool => $get('link_mode') === 'page')
                        ->required(fn (Get $get): bool => $get('link_mode') === 'page'),
                ])
                ->collapsible()
                ->defaultItems(0)
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.before-after-grid';
    }
}
