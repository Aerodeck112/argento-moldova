<?php

namespace App\Filament\Resources\ShippingZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->alphaDash()->maxLength(32)->unique(ignoreRecord: true)->disabledOn('edit'),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('fee_minor')->required()->numeric()->minValue(0),
            Toggle::make('free_eligible')->default(true)->helperText('Zona beneficiază de transport gratuit peste pragul configurat.'),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
