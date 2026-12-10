<?php

namespace App\Filament\Resources\OutboxEmails;

use App\Models\OutboxEmail;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Listă numai pentru citire. */
class OutboxEmailResource extends Resource
{
    protected static ?string $model = OutboxEmail::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'E-mailuri trimise';

    protected static ?string $modelLabel = 'mesaj';

    protected static ?string $pluralModelLabel = 'E-mailuri trimise';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'accountant'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Creat')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->sortable(),
                TextColumn::make('to')->label('Către')->searchable(),
                TextColumn::make('subject')->label('Subiect')->searchable()->wrap(),
                TextColumn::make('template')->label('Șablon')->placeholder('—'),
                TextColumn::make('status')->label('Stare')->badge()
                    ->formatStateUsing(fn ($state) => ['queued' => 'în coadă', 'sent' => 'trimis', 'failed' => 'eșuat', 'suppressed' => 'reținut (staging)'][$state] ?? $state)
                    ->color(fn ($state) => ['sent' => 'success', 'failed' => 'danger', 'suppressed' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('error')->label('Eroare')->placeholder('—')->wrap(),
            ])
            ->filters([SelectFilter::make('status')->options(['queued' => 'în coadă', 'sent' => 'trimis', 'failed' => 'eșuat', 'suppressed' => 'reținut (staging)'])])
            ->recordActions([\Filament\Actions\Action::make('view')->label('Vezi')->modalHeading(fn ($record) => $record->subject)->modalSubmitAction(false)->modalCancelActionLabel('Închide')
                ->modalContent(fn ($record) => new \Illuminate\Support\HtmlString('<pre style="white-space:pre-wrap;font-size:13px">'.e($record->body).'</pre>'))])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListOutboxEmails::route('/')];
    }
}
