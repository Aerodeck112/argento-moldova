<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Outlet;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('phone')->tel()->maxLength(32),
            Select::make('role')->options(User::ROLES)->required()->live(),
            Select::make('company_id')->relationship('company', 'name')->searchable()->preload()
                ->visible(fn (Get $get) => in_array($get('role'), ['b2b_buyer', 'b2b_admin'], true))
                ->required(fn (Get $get) => in_array($get('role'), ['b2b_buyer', 'b2b_admin'], true))->live(),
            Select::make('outlets')->label('Puncte de vânzare permise')->multiple()->preload()
                ->relationship('outlets', 'name', fn ($query, Get $get) => $query->where('company_id', $get('company_id') ?: 0))
                ->visible(fn (Get $get) => $get('role') === 'b2b_buyer')
                ->helperText('Responsabilul de magazin comandă și vede documente numai pentru aceste puncte.'),
            TextInput::make('car_plate')->label('Mașina de firmă (număr)')->maxLength(16)->visible(fn (Get $get) => $get('role') === 'agent')
                ->helperText('Dacă este completat, agentul trimite săptămânal poze ale mașinii (notificare vineri 17:00, termen luni 09:00).'),
            TextInput::make('password')->password()->revealable()->minLength(10)
                ->dehydrated(fn ($state) => filled($state))->required(fn (string $operation) => $operation === 'create')
                ->helperText('Minimum 10 caractere. La editare, lăsați gol pentru a păstra parola.'),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
