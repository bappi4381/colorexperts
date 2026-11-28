<?php

namespace App\Filament\Widgets;

use App\Models\Page;
use App\Services\DivisionContext;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentEdits extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recently edited pages';

    public function table(Table $table): Table
    {
        $query = Page::query()
            ->with(['updater', 'division'])
            ->latest('updated_at')
            ->limit(8);

        app(DivisionContext::class)->applyToQuery($query);

        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->placeholder('Shared')
                    ->badge(),
                Tables\Columns\TextColumn::make('updater.name')
                    ->label('Editor')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->since()
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
