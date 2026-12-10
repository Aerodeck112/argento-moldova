<?php

namespace App\Filament\Resources\PartnerRequests;

use App\Filament\Resources\PartnerRequests\Pages\CreatePartnerRequest;
use App\Filament\Resources\PartnerRequests\Pages\EditPartnerRequest;
use App\Filament\Resources\PartnerRequests\Pages\ListPartnerRequests;
use App\Filament\Resources\PartnerRequests\Schemas\PartnerRequestForm;
use App\Filament\Resources\PartnerRequests\Tables\PartnerRequestsTable;
use App\Models\PartnerRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PartnerRequestResource extends Resource
{
    protected static ?string $model = PartnerRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'B2B';

    protected static ?string $navigationLabel = 'Solicitări de parteneriat';

    protected static ?string $modelLabel = 'solicitare';

    protected static ?string $pluralModelLabel = 'solicitări';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerRequests::route('/'),
            'create' => CreatePartnerRequest::route('/create'),
            'edit' => EditPartnerRequest::route('/{record}/edit'),
        ];
    }
}
