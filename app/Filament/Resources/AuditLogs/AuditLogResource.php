<?php

namespace App\Filament\Resources\AuditLogs;

use App\Models\AuditLog;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Listă numai pentru citire. */
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Jurnal de modificări';

    protected static ?string $modelLabel = 'înregistrare';

    protected static ?string $pluralModelLabel = 'Jurnal de modificări';

    protected static ?int $navigationSort = 5;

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
                TextColumn::make('created_at')->label('Când')->dateTime('d.m.Y H:i:s', 'Europe/Chisinau')->sortable(),
                TextColumn::make('user.name')->label('Cine')->placeholder('sistem')->searchable(),
                TextColumn::make('action')->label('Acțiune')->badge()->searchable(),
                TextColumn::make('entity')->label('Obiect')->state(fn ($record) => $record->entity_type ? $record->entity_type.' #'.$record->entity_id : '—'),
                TextColumn::make('before')->label('Înainte')->state(fn ($record) => $record->before)->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Str::limit(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 300) : '—')->wrap(),
                TextColumn::make('after')->label('După')->state(fn ($record) => $record->after)->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Str::limit(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 300) : '—')->wrap(),
                TextColumn::make('note')->label('Notă')->wrap()->placeholder('—'),
                TextColumn::make('ip')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditLogs::route('/')];
    }
}
