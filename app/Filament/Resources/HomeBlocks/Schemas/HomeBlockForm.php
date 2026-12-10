<?php

namespace App\Filament\Resources\HomeBlocks\Schemas;

use App\Models\HomeBlock;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class HomeBlockForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')->label('Tip bloc')->options(HomeBlock::TYPES)->required()->live(),
                TextInput::make('title')->label('Titlu')->default(null)
                    ->helperText('La slider este doar o denumire internă; titlurile vizibile se scriu la fiecare imagine.'),
                Repeater::make('data.slides')->label('Imagini slider')->columnSpanFull()->columns(2)
                    ->visible(fn (Get $get) => $get('type') === 'slider')
                    ->addActionLabel('Adaugă imagine')->reorderable()->collapsible()->minItems(1)->maxItems(8)
                    ->itemLabel(fn (array $state) => $state['title'] ?? null)
                    ->schema([
                        FileUpload::make('image')->label('Imagine (recomandat 1920×900, sub 400 KB)')->disk('media')->directory('slider')
                            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)->required()->columnSpanFull(),
                        TextInput::make('title')->label('Titlu')->required()->maxLength(90),
                        TextInput::make('tab')->label('Eticheta scurtă din bara de jos')->required()->maxLength(18),
                        Textarea::make('text')->label('Text')->rows(2)->maxLength(220)->columnSpanFull(),
                        TextInput::make('button')->label('Textul butonului')->maxLength(40),
                        TextInput::make('url')->label('Adresa butonului')->placeholder('/magazin/')->maxLength(255),
                        Select::make('focus')->label('Partea importantă a imaginii')->options(['left' => 'Stânga', 'center' => 'Centru', 'right' => 'Dreapta'])->default('center'),
                    ]),
                Textarea::make('data.text')->label('Text')->rows(3)->columnSpanFull()
                    ->visible(fn (Get $get) => in_array($get('type'), ['hero', 'partner_cta', 'configurator'], true)),
                Textarea::make('data.html')->label('Conținut HTML')->rows(8)->columnSpanFull()
                    ->visible(fn (Get $get) => $get('type') === 'text'),
                TextInput::make('position')->label('Poziție')->required()->numeric()->default(0),
                Toggle::make('is_active')->label('Activ')->default(true),
            ]);
    }
}
