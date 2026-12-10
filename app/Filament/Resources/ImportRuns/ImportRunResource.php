<?php

namespace App\Filament\Resources\ImportRuns;

use App\Models\ImportRun;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Listă numai pentru citire. */
class ImportRunResource extends Resource
{
    protected static ?string $model = ImportRun::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Importuri catalog';

    protected static ?string $modelLabel = 'rulare';

    protected static ?string $pluralModelLabel = 'Importuri catalog';

    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('started_at')->label('Pornit')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->sortable(),
                TextColumn::make('source')->label('Sursă')->wrap(),
                IconColumn::make('dry_run')->label('Simulare')->boolean(),
                TextColumn::make('status')->label('Stare')->badge(),
                TextColumn::make('summary')->label('Rezumat')->state(fn ($record) => $record->summary)->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Str::limit(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 300) : '—')->wrap(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListImportRuns::route('/')];
    }
}
