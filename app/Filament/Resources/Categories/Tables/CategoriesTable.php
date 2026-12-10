<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->formatStateUsing(fn ($state, $record) => str_repeat('— ', $record->depth).$state)->searchable(),
                TextColumn::make('path')->fontFamily('mono')->toggleable(),
                TextColumn::make('products_count')->counts('products')->label('Produse'),
                TextColumn::make('position')->sortable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('path')
            ->paginated([50, 100]);
    }
}
