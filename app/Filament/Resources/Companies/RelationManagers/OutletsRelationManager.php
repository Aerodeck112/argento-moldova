<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OutletsRelationManager extends RelationManager
{
    protected static string $relationship = 'outlets';

    protected static ?string $title = 'Puncte de vânzare';

    protected static ?string $modelLabel = 'punct de vânzare';

    protected static ?string $pluralModelLabel = 'puncte de vânzare';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('onec_address_id')->label('ID adresă de livrare în 1C')->maxLength(64),
            Select::make('district')->options(array_combine(config('moldova.districts'), config('moldova.districts')))->searchable()->required(),
            TextInput::make('locality_name')->label('Localitate')->required()->maxLength(160),
            TextInput::make('street')->label('Stradă, număr')->maxLength(255),
            TextInput::make('contact_name')->label('Persoană de contact')->maxLength(255),
            TextInput::make('contact_phone')->tel()->maxLength(32),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('addr')->label('Adresă')->state(fn ($record) => trim("{$record->street}, {$record->locality_name}, {$record->district}", ', ')),
                TextColumn::make('users.name')->label('Persoane autorizate')->badge()->placeholder('doar administratorul firmei'),
                TextColumn::make('onec_address_id')->label('ID 1C')->placeholder('—'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()]);
    }
}
