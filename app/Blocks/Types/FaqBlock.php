<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class FaqBlock extends Block
{
    public function type(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return 'FAQ';
    }

    public function icon(): string
    {
        return 'heroicon-o-question-mark-circle';
    }

    public function description(): string
    {
        return 'Frequently asked questions and answers.';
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
                ->helperText('Optional small label above the title.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the FAQ list.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Optional one-line intro under the title.'),
            Repeater::make('items')
                ->label('Questions')
                ->helperText('Add each question and its answer.')
                ->schema([
                    TextInput::make('question')
                        ->label('Question')
                        ->required()
                        ->helperText('What visitors commonly ask.'),
                    Textarea::make('answer')
                        ->label('Answer')
                        ->required()
                        ->rows(3)
                        ->helperText('Clear answer in plain English.'),
                ])
                ->collapsible()
                ->defaultItems(1)
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.faq';
    }
}
