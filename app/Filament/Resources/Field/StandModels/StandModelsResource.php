<?php

namespace App\Filament\Resources\Field\StandModels;

use App\Filament\Resources\Field\StandModels\Pages\ManageStandModels;
use App\Models\StandModel;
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

class StandModelsResource extends Resource
{
    protected static ?string $model = StandModel::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Modele de stand';

    protected static ?string $modelLabel = 'model de stand';

    protected static ?string $pluralModelLabel = 'modele de stand';

    protected static ?int $navigationSort = 7;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Denumire')->required()->maxLength(255),
            TextInput::make('dimensions')->label('Dimensiuni')->maxLength(255)->placeholder('ex. 100 × 40 × 200 cm'),
            TextInput::make('capacity')->label('Capacitate')->maxLength(255)->placeholder('ex. 120 de cârlige'),
            Toggle::make('is_active')->label('Disponibil pentru propuneri')->default(true),
            Textarea::make('description')->label('Descriere')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Denumire')->searchable(),
                TextColumn::make('dimensions')->label('Dimensiuni')->placeholder('—'),
                TextColumn::make('capacity')->label('Capacitate')->placeholder('—'),
                IconColumn::make('is_active')->label('Activ')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->visible(fn (StandModel $r) => ! \App\Models\Stand::query()->where('stand_model_id', $r->id)->exists())]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageStandModels::route('/')];
    }
}
