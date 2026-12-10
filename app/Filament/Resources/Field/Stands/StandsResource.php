<?php

namespace App\Filament\Resources\Field\Stands;

use App\Filament\Resources\Field\Stands\Pages\ManageStands;
use App\Models\Stand;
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
use App\Models\StandEvent;
use App\Models\User;

class StandsResource extends Resource
{
    protected static ?string $model = Stand::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Standuri';

    protected static ?string $modelLabel = 'stand';

    protected static ?string $pluralModelLabel = 'standuri';

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Identificator (eticheta de pe stand)')->required()->maxLength(24)->unique(ignoreRecord: true),
            Select::make('stand_model_id')->label('Model')->relationship('model', 'name')->preload(),
            Select::make('owner')->label('Proprietar')->options(['argento' => 'Argento', 'client' => 'Clientul'])->required()->default('argento'),
            Select::make('responsible_id')->label('Agent responsabil')->options(fn () => User::query()->where('role', 'agent')->where('is_active', true)->pluck('name', 'id')),
            Select::make('company_id')->label('Client')->relationship('company', 'name')->searchable()->preload()->required()->live(),
            Select::make('outlet_id')->label('Punct')->options(fn (\Filament\Schemas\Components\Utilities\Get $get) => \App\Models\Outlet::query()->where('company_id', $get('company_id') ?: 0)->pluck('name', 'id'))->required(),
            Select::make('goods_status')->label('Marfa de pe stand')->options(Stand::GOODS)->placeholder('nestabilit'),
            DatePicker::make('installed_on')->label('Instalat la'),
            Textarea::make('assortment')->label('Sortiment convenit')->rows(4)->maxLength(3000)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Cod')->searchable()->sortable(),
                TextColumn::make('model.name')->label('Model')->placeholder('de stabilit'),
                TextColumn::make('company.name')->label('Client')->searchable()->description(fn (Stand $r) => $r->outlet?->name),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => Stand::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['proposed' => 'warning', 'approved' => 'info', 'installed' => 'success', 'rejected' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('installed_on')->label('Instalat')->date('d.m.Y')->placeholder('—'),
                TextColumn::make('last_checked_on')->label('Ultima verificare')->date('d.m.Y')->placeholder('—'),
                TextColumn::make('responsible.name')->label('Agent')->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label('Stare')->options(Stand::STATUSES)])
            ->recordActions([
                Action::make('history')->label('Istoric')->icon('heroicon-o-clock')->color('gray')->modalSubmitAction(false)->modalCancelActionLabel('Închide')
                    ->modalHeading(fn (Stand $r) => 'Stand '.$r->code)->modalContent(fn (Stand $r) => view('admin.field.stand', ['s' => $r->load('events.user:id,name', 'events.files', 'events.outlet:id,name')])),
                Action::make('approve')->label('Aprobă')->color('success')->requiresConfirmation()->visible(fn (Stand $r) => $r->status === 'proposed')
                    ->action(fn (Stand $r) => self::decide($r, 'approved', null)),
                Action::make('reject')->label('Respinge')->color('danger')->visible(fn (Stand $r) => $r->status === 'proposed')
                    ->schema([Textarea::make('reason')->label('Motiv')->required()->maxLength(1000)])
                    ->action(fn (Stand $r, array $data) => self::decide($r, 'rejected', $data['reason'])),
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    private static function decide(Stand $r, string $to, ?string $note): void
    {
        $r->update(['status' => $to]);
        StandEvent::query()->create(['stand_id' => $r->id, 'type' => $to, 'user_id' => auth()->id(), 'outlet_id' => $r->outlet_id, 'note' => $note]);
        \App\Models\AuditLog::record('stand.'.$to, $r, null, ['note' => $note]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStands::route('/')];
    }
}
