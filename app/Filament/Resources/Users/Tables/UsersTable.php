<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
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
            ->recordActions([self::resetMfa(), EditAction::make()]);
    }

    /**
     * Șterge configurarea autentificării în doi pași a unui utilizator (telefon pierdut, configurare neterminată).
     * La următoarea intrare în panou i se cere să o configureze din nou.
     */
    public static function resetMfa(): Action
    {
        return Action::make('resetMfa')->label('Resetează 2FA')->icon('heroicon-o-device-phone-mobile')->color('warning')
            ->visible(fn (User $record) => auth()->user()?->role === 'admin' && filled($record->app_authentication_secret))
            ->requiresConfirmation()
            ->modalHeading(fn (User $record) => 'Resetați autentificarea în doi pași pentru '.$record->name.'?')
            ->modalDescription('Codurile din aplicația de pe telefonul vechi și codurile de rezervă nu vor mai funcționa. La următoarea intrare în panou, utilizatorul scanează un cod QR nou. Parola rămâne aceeași.')
            ->modalSubmitActionLabel('Resetează')
            ->action(function (User $record) {
                $record->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
                \App\Models\AuditLog::record('user.mfa_reset', $record, ['mfa' => true], ['mfa' => false]);
                Notification::make()->success()->title('Autentificarea în doi pași a fost resetată')
                    ->body($record->name.' o va configura din nou la următoarea intrare în panou.')->send();
            });
    }
}
