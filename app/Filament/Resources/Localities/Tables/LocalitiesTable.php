<?php

namespace App\Filament\Resources\Localities\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LocalitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('district')->sortable()->searchable(),
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('zone.name')->placeholder('ofertă de transport')->badge(),
            ])
            ->filters([
                SelectFilter::make('shipping_zone_id')->relationship('zone', 'name')->label('Zonă'),
                SelectFilter::make('district')->options(array_combine(config('moldova.districts'), config('moldova.districts'))),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('district');
    }
}
