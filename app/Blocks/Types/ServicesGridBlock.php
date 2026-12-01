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

class ServicesGridBlock extends Block
{
    public function type(): string
    {
        return 'services_grid';
    }

    public function label(): string
    {
        return 'Services grid';
    }

    public function icon(): string
    {
        return 'heroicon-o-rectangle-group';
    }

    public function description(): string
    {
        return 'Grid of service cards — manual or linked to pages.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'intro_text' => '',
            'cards' => [],
            'more_label' => null,
            'more_url' => null,
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title, e.g. Services.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the services grid.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('One-line intro under the title.'),
            Repeater::make('cards')
                ->label('Cards')
                ->helperText('Each card can be filled in manually or linked to a published page.')
                ->schema([
                    Select::make('mode')
                        ->label('Card mode')
                        ->options([
                            'manual' => 'Manual',
                            'page' => 'From page',
                        ])
                        ->required()
                        ->default('manual')
                        ->live()
                        ->helperText('Manual lets you type title and link. From page pulls from a published page.'),
                    FileUpload::make('icon_image')
                        ->label('Icon image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('Optional icon for the card.'),
                    TextInput::make('title')
                        ->label('Title')
                        ->helperText('Shown on the card. Leave blank when using a page if you want the page title.'),
                    Textarea::make('description')
                        ->label('Description')
                        ->rows(2)
                        ->helperText('Short card description under the title.'),
                    TextInput::make('price_from')
                        ->label('Price from')
                        ->helperText('Manual cards only. Page cards always use the linked plan startsFrom().')
                        ->visible(fn (Get $get): bool => $get('mode') !== 'page'),
                    TextInput::make('link')
                        ->label('Link')
                        ->url()
                        ->helperText('Where this card should go.')
                        ->visible(fn (Get $get): bool => $get('mode') !== 'page'),
                    Select::make('page_id')
                        ->label('Page')
                        ->searchable()
                        ->options(fn (): array => Page::query()
                            ->where('status', PageStatus::Published)
                            ->orderBy('title')
                            ->pluck('title', 'id')
                            ->all())
                        ->helperText('The published page this card represents. Price comes from its pricing plan.')
                        ->visible(fn (Get $get): bool => $get('mode') === 'page')
                        ->required(fn (Get $get): bool => $get('mode') === 'page'),
                ])
                ->collapsible()
                ->defaultItems(0)
                ->columnSpanFull(),
            TextInput::make('more_label')
                ->label('More label')
                ->helperText('Optional “Check for more” link text.'),
            TextInput::make('more_url')
                ->label('More URL')
                ->url()
                ->helperText('Where the “Check for more” link goes.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.services-grid';
    }
}
