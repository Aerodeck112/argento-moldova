<?php

namespace App\Filament\Resources\Field\Contracts;

use App\Filament\Resources\Field\Contracts\Pages\ManageContracts;
use App\Models\Contract;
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

class ContractsResource extends Resource
{
    protected static ?string $model = Contract::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Contracte';

    protected static ?string $modelLabel = 'contract';

    protected static ?string $pluralModelLabel = 'contracte';

    protected static ?int $navigationSort = 8;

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
            ->modifyQueryUsing(fn ($query) => $query->with('company:id,name', 'outlet:id,name', 'uploader:id,name')->withCount('files'))
            ->columns([
                TextColumn::make('company.name')->label('Firmă')->searchable()->description(fn (Contract $r) => $r->outlet?->name ?? 'toată firma'),
                TextColumn::make('number')->label('Număr')->placeholder('fără număr')->searchable(),
                TextColumn::make('version')->label('Versiune')->prefix('v'),
                TextColumn::make('signed_on')->label('Semnat')->date('d.m.Y')->placeholder('—'),
                TextColumn::make('expires_on')->label('Expiră')->date('d.m.Y')->placeholder('—')->color(fn (Contract $r) => $r->expires_on && $r->expires_on->isPast() ? 'danger' : null)->sortable(),
                TextColumn::make('files_count')->label('Pagini'),
                TextColumn::make('uploader.name')->label('Încărcat de')->description(fn (Contract $r) => $r->created_at?->timezone('Europe/Chisinau')->format('d.m.Y H:i')),
            ])
            ->recordActions([
                Action::make('view')->label('Pagini')->icon('heroicon-o-eye')->modalSubmitAction(false)->modalCancelActionLabel('Închide')
                    ->modalHeading(fn (Contract $r) => $r->company?->name.' · '.($r->number ?: 'fără număr').' v'.$r->version)->modalContent(fn (Contract $r) => view('admin.field.files', ['files' => $r->files, 'note' => $r->note])),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageContracts::route('/')];
    }
}
