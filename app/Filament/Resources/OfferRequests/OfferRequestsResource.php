<?php

namespace App\Filament\Resources\OfferRequests;

use App\Filament\Resources\OfferRequests\Pages\ManageOfferRequests;
use App\Models\AuditLog;
use App\Models\OfferRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Cererile de ofertă și de mostre venite din butonul „Contact rapid”. */
class OfferRequestsResource extends Resource
{
    protected static ?string $model = OfferRequest::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Comenzi';

    protected static ?string $navigationLabel = 'Cereri de ofertă';

    protected static ?string $modelLabel = 'cerere de ofertă';

    protected static ?string $pluralModelLabel = 'cereri de ofertă';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'accountant'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = OfferRequest::query()->where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Primită')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->sortable()->description(fn (OfferRequest $r) => $r->reference),
                TextColumn::make('name')->label('Cine')->searchable(['name', 'company_name', 'phone'])->description(fn (OfferRequest $r) => trim(($r->company_name ? $r->company_name.' · ' : '').$r->phone)),
                TextColumn::make('type')->label('Tip')->badge()->formatStateUsing(fn ($state) => OfferRequest::TYPES[$state] ?? $state)->color(fn ($state) => $state === 'mostre' ? 'info' : 'gray'),
                TextColumn::make('message')->label('Ce cere')->wrap()->limit(180)->description(fn (OfferRequest $r) => $r->product?->name),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => OfferRequest::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['new' => 'warning', 'in_work' => 'info', 'done' => 'success', 'spam' => 'gray'][$state] ?? 'gray')
                    ->description(fn (OfferRequest $r) => $r->assignee?->name),
            ])
            ->filters([SelectFilter::make('status')->label('Stare')->options(OfferRequest::STATUSES), SelectFilter::make('type')->label('Tip')->options(OfferRequest::TYPES)])
            ->recordActions([
                Action::make('call')->label('Sună')->icon('heroicon-o-phone')->url(fn (OfferRequest $r) => 'tel:'.preg_replace('/[^+0-9]/', '', $r->phone)),
                Action::make('handle')->label('Actualizează')->icon('heroicon-o-pencil-square')
                    ->fillForm(fn (OfferRequest $r) => ['status' => $r->status, 'assigned_to' => $r->assigned_to ?? auth()->id(), 'internal_note' => $r->internal_note])
                    ->schema([
                        Select::make('status')->label('Stare')->options(OfferRequest::STATUSES)->required()->native(false),
                        Select::make('assigned_to')->label('Se ocupă')->options(fn () => User::query()->whereIn('role', ['admin', 'accountant', 'agent'])->where('is_active', true)->orderBy('name')->pluck('name', 'id'))->searchable(),
                        Textarea::make('internal_note')->label('Notă internă (ce s-a discutat, ce ofertă s-a dat)')->rows(4)->maxLength(2000),
                    ])
                    ->action(function (OfferRequest $r, array $data) {
                        $before = $r->only(['status', 'assigned_to', 'internal_note']);
                        $r->update($data);
                        AuditLog::record('offer_request.update', $r, $before, $r->only(['status', 'assigned_to', 'internal_note']));
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageOfferRequests::route('/')];
    }
}
