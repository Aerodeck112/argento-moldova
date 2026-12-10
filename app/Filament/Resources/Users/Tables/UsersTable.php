<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->badge()->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state),
                TextColumn::make('company.name')->placeholder('—'),
                IconColumn::make('mfa')->label('2FA')->state(fn (User $record) => filled($record->app_authentication_secret))->boolean(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('last_login_at')->dateTime('d.m.Y H:i')->placeholder('niciodată')->sortable(),
            ])
            ->filters([SelectFilter::make('role')->options(User::ROLES)])
            ->recordActions([EditAction::make()]);
    }
}
