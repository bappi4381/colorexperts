<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class StepsBlock extends Block
{
    public function type(): string
    {
        return 'steps';
    }

    public function label(): string
    {
        return 'Steps';
    }

    public function icon(): string
    {
        return 'heroicon-o-queue-list';
    }

    public function description(): string
    {
        return 'Numbered process steps with titles and text.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => '',
            'section_title' => '',
            'intro_text' => '',
            'items' => [],
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title, e.g. How it works.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the steps.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Short introduction under the title.'),
            Repeater::make('items')
                ->label('Steps')
                ->helperText('List the steps in order. They are numbered automatically.')
                ->schema([
                    FileUpload::make('icon_image')
                        ->label('Icon image')
                        ->image()
                        ->disk('public')
                        ->directory('pages/blocks')
                        ->visibility('public')
                        ->helperText('Optional icon for this step.'),
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->helperText('Short step name.'),
                    Textarea::make('text')
                        ->label('Text')
                        ->rows(2)
                        ->helperText('What happens in this step.'),
                ])
                ->collapsible()
                ->defaultItems(3)
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.steps';
    }
}
