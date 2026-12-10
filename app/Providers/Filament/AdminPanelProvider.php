<?php

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        $labels = config('admin_labels');
        $label = fn (string $name) => $labels[$name] ?? null;

        \Filament\Forms\Components\Field::configureUsing(function (\Filament\Forms\Components\Field $f) use ($label) {
            if ($l = $label($f->getName())) {
                $f->label($l);
            }
        });
        \Filament\Tables\Columns\Column::configureUsing(function (\Filament\Tables\Columns\Column $c) use ($label) {
            if ($l = $label($c->getName())) {
                $c->label($l);
            }
        });
        // Sumele sunt stocate în bani; în panou se introduc și se afișează în MDL.
        \Filament\Forms\Components\TextInput::configureUsing(function (\Filament\Forms\Components\TextInput $f) {
            if (str_ends_with($f->getName(), '_minor')) {
                $f->suffix('MDL')
                    ->formatStateUsing(fn ($state) => $state === null || $state === '' ? null : number_format($state / 100, 2, '.', ''))
                    ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : \App\Domain\Support\Money::fromDecimal($state));
            } elseif (str_ends_with($f->getName(), '_bp')) {
                $f->suffix('%')
                    ->formatStateUsing(fn ($state) => $state === null || $state === '' ? null : rtrim(rtrim(number_format($state / 100, 2, '.', ''), '0'), '.'))
                    ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (int) round(((float) str_replace(',', '.', (string) $state)) * 100));
            }
        });
        \Filament\Tables\Columns\TextColumn::configureUsing(function (\Filament\Tables\Columns\TextColumn $c) {
            if (str_ends_with($c->getName(), '_minor')) {
                $c->formatStateUsing(fn ($state) => $state === null ? '—' : \App\Domain\Support\Money::format((int) $state))->alignEnd();
            } elseif (str_ends_with($c->getName(), '_bp')) {
                $c->formatStateUsing(fn ($state) => $state === null ? '—' : \App\Domain\Support\Money::percentLabel((int) $state));
            }
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->defaultAvatarProvider(\App\Support\LocalAvatarProvider::class)
            ->login()
            ->profile()
            // Al doilea factor (TOTP) este obligatoriu pentru administrator și contabilitate.
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: ! app()->environment('testing') && (bool) env('ARGENTO_MFA_REQUIRED', true))
            ->brandName('Argento · administrare')
            ->brandLogo(fn () => asset('img/argento-logo.svg'))
            ->brandLogoHeight('2.6rem')
            ->colors(['primary' => Color::Amber, 'gray' => Color::Zinc])
            ->navigationGroups([
                NavigationGroup::make('Comenzi'),
                NavigationGroup::make('B2B'),
                NavigationGroup::make('Catalog'),
                NavigationGroup::make('Conținut'),
                NavigationGroup::make('Livrare și plată'),
                NavigationGroup::make('Sistem'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
