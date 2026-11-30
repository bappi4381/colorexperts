<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Models\PostCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class LatestPostsBlock extends Block
{
    public function type(): string
    {
        return 'latest_posts';
    }

    public function label(): string
    {
        return 'Latest posts';
    }

    public function icon(): string
    {
        return 'heroicon-o-newspaper';
    }

    public function description(): string
    {
        return 'Recent blog posts from the Posts library, optionally filtered by category.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            // Stores count / category_id only — never embed full post records.
            'eyebrow' => '',
            'section_title' => '',
            'subtext' => '',
            'count' => 3,
            'category_id' => null,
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
                ->helperText('Optional heading above the posts.'),
            TextInput::make('subtext')
                ->label('Subtext')
                ->helperText('Optional short line under the title.'),
            TextInput::make('count')
                ->label('Number of posts')
                ->numeric()
                ->minValue(3)
                ->maxValue(8)
                ->required()
                ->default(3)
                ->helperText('How many recent posts to show (3–8).'),
            Select::make('category_id')
                ->label('Category filter')
                ->nullable()
                ->searchable()
                ->placeholder('All categories')
                ->options(fn (): array => PostCategory::query()
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->helperText('Optional. Only show posts from one category.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.latest-posts';
    }
}
