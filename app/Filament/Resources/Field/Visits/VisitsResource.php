<?php

namespace App\Filament\Resources\Field\Visits;

use App\Filament\Resources\Field\Visits\Pages\ManageVisits;
use App\Models\Visit;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\User;

class VisitsResource extends Resource
{
    protected static ?string $model = Visit::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Vizite';

    protected static ?string $modelLabel = 'vizită';

    protected static ?string $pluralModelLabel = 'vizite';

    protected static ?int $navigationSort = 3;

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
            ->modifyQueryUsing(fn ($query) => $query->with('company:id,name', 'outlet:id,name', 'prospect:id,name', 'agent:id,name')->withCount('files'))
            ->columns([
                TextColumn::make('visited_at')->label('Ora vizitei')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->sortable(),
                TextColumn::make('agent.name')->label('Agent'),
                TextColumn::make('place')->label('Client / prospect')->state(fn (Visit $r) => $r->place()),
                TextColumn::make('geo_status')->label('Loc')->badge()->formatStateUsing(fn ($state) => $state === 'ok' ? 'GPS' : 'declarat')->color(fn ($state) => $state === 'ok' ? 'success' : 'warning')
                    ->description(fn (Visit $r) => $r->geo_status === 'ok' ? number_format($r->lat, 5, '.', '').', '.number_format($r->lng, 5, '.', '').' (±'.($r->accuracy_m ?? '?').' m)' : $r->declared_location.' · '.$r->geo_reason),
                TextColumn::make('files_count')->label('Poze'),
                TextColumn::make('return_on')->label('Revenire')->date('d.m.Y')->placeholder('—'),
            ])
            ->filters([SelectFilter::make('agent_id')->label('Agent')->options(fn () => User::query()->where('role', 'agent')->pluck('name', 'id')),
                SelectFilter::make('geo_status')->label('Loc')->options(['ok' => 'GPS', 'declared' => 'declarat'])])
            ->recordActions([
                Action::make('view')->label('Detalii')->icon('heroicon-o-eye')->modalSubmitAction(false)->modalCancelActionLabel('Închide')
                    ->modalHeading(fn (Visit $r) => $r->place())->modalContent(fn (Visit $r) => view('admin.field.visit', ['v' => $r->load('files')])),
            ])
            ->defaultSort('visited_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageVisits::route('/')];
    }
}
