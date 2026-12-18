<?php

namespace App\Filament\Resources\MailContacts;

use App\Filament\Resources\MailContacts\Pages\ManageMailContacts;
use App\Models\MailContact;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MailContactsResource extends Resource
{
    protected static ?string $model = MailContact::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Contacte email';

    protected static ?string $modelLabel = 'contact';

    protected static ?string $pluralModelLabel = 'contacte email';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('segment')->options(MailContact::SEGMENTS)->required()->native(false),
            TextInput::make('name')->label('Nume')->maxLength(255),
            TextInput::make('company_name')->label('Firmă')->maxLength(255),
            TextInput::make('phone')->label('Telefon')->maxLength(32),
            Select::make('district')->label('Raion / municipiu')->options(array_combine(config('moldova.districts'), config('moldova.districts')))->searchable(),
            Select::make('basis')->label('Temeiul contactării')->options(MailContact::BASES)->required()->native(false)
                ->helperText('De ce avem voie să îi scriem. Pentru persoane fizice folosiți doar acordul propriu sau relația de client.'),
            TextInput::make('source')->label('De unde avem adresa')->required()->maxLength(160)->default('adăugat manual'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->searchable()->sortable()->description(fn (MailContact $r) => trim(($r->company_name ?? '').' '.($r->name ?? '')) ?: null),
                TextColumn::make('segment')->badge()->formatStateUsing(fn ($state) => MailContact::SEGMENTS[$state] ?? $state)->sortable(),
                TextColumn::make('basis')->label('Temei')->formatStateUsing(fn ($state) => MailContact::BASES[$state] ?? $state)->description(fn (MailContact $r) => $r->source)->wrap(),
                TextColumn::make('district')->label('Raion')->toggleable()->placeholder('—'),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => MailContact::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['active' => 'success', 'pending' => 'warning', 'unsubscribed' => 'gray', 'bounced' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('created_at')->label('Adăugat')->date('d.m.Y')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('segment')->options(MailContact::SEGMENTS),
                SelectFilter::make('status')->label('Stare')->options(MailContact::STATUSES),
                SelectFilter::make('basis')->label('Temei')->options(MailContact::BASES),
            ])
            ->recordActions([
                Action::make('unsub')->label('Dezabonează')->color('gray')->icon('heroicon-o-no-symbol')->requiresConfirmation()
                    ->visible(fn (MailContact $r) => $r->status !== 'unsubscribed')
                    ->action(fn (MailContact $r) => app(\App\Services\Marketing::class)->unsubscribe($r->token)),
                EditAction::make()->visible(fn (MailContact $r) => $r->status !== 'unsubscribed'),
                DeleteAction::make()->visible(fn (MailContact $r) => $r->status !== 'unsubscribed')
                    ->modalDescription('Ștergeți doar contactele introduse greșit. Pentru cineva care nu mai vrea emailuri folosiți „Dezabonează”, ca adresa să rămână blocată.'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMailContacts::route('/')];
    }
}
