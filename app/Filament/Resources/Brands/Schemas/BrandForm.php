<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->alphaDash()->maxLength(191)->unique(ignoreRecord: true),
            Toggle::make('is_own_range')->helperText('Bifați numai pentru mărcile proprii ale grupului Argento. Produsele lor apar în secțiunea „Gama proprie” și primesc eticheta galbenă.')->columnSpanFull(),
            Textarea::make('description')->rows(3)->columnSpanFull(),
            TextInput::make('seo_title')->maxLength(70),
            Textarea::make('seo_description')->rows(2)->maxLength(160),
        ]);
    }
}
