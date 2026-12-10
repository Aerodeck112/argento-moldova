<?php

namespace App\Filament\Resources\Localities\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LocalityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('district')->options(array_combine(config('moldova.districts'), config('moldova.districts')))->required()->searchable(),
            TextInput::make('name')->required()->maxLength(160)
                ->helperText('Aceeași localitate (raion + denumire) poate exista o singură dată, deci are un singur tarif.'),
            Select::make('shipping_zone_id')->relationship('zone', 'name')->placeholder('Fără zonă: ofertă de transport'),
        ]);
    }
}
