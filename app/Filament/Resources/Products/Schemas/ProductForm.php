<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Domain\Support\Money;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Conținut (administrat în platformă)')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('slug')->required()->maxLength(191)->unique(ignoreRecord: true)->alphaDash()
                    ->helperText('Schimbarea adresei necesită o redirecționare 301 de la adresa veche.'),
                Select::make('brand_id')->relationship('brand', 'name')->searchable()->preload(),
                Select::make('status')->options(['draft' => 'Ciornă', 'published' => 'Publicat', 'archived' => 'Arhivat'])->required(),
                Select::make('categories')->label('Categorii')->relationship('categories', 'name')->multiple()->preload()->searchable()
                    ->getOptionLabelFromRecordUsing(fn (Category $c) => str_repeat('— ', $c->depth).$c->name),
                Select::make('primary_category_id')->relationship('primaryCategory', 'name')->searchable()->preload()
                    ->helperText('Folosită în firul de navigare și în datele structurate.'),
                RichEditor::make('description')->columnSpanFull()->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'h2', 'h3', 'link', 'undo', 'redo']),
                Textarea::make('short_description')->rows(2)->columnSpanFull(),
                Textarea::make('keywords')->rows(2)->columnSpanFull()->helperText('Sinonime și termeni de căutare, separați prin virgulă. Nu apar în pagină.'),
            ]),
            Section::make('SEO')->columns(1)->collapsed()->schema([
                TextInput::make('seo_title')->maxLength(70)->helperText('Dacă rămâne gol: denumirea produsului + codul.'),
                Textarea::make('seo_description')->rows(2)->maxLength(160)->helperText('Dacă rămâne goală: începutul descrierii.'),
            ]),
            Section::make('Origine')->columns(2)->collapsed()->schema([
                Select::make('origin_country')->options(['RO' => 'România', 'MD' => 'Republica Moldova', 'DE' => 'Germania', 'IT' => 'Italia', 'PL' => 'Polonia', 'ES' => 'Spania', 'CZ' => 'Cehia', 'BG' => 'Bulgaria', 'CN' => 'China', 'TR' => 'Turcia']),
                Toggle::make('origin_confirmed')->helperText('Originea apare pe fișa produsului numai dacă este confirmată de furnizor sau de documente.'),
            ]),
            Section::make('Informații de sistem')->columns(3)->collapsed()->schema([
                TextEntry::make('wc_id')->label('ID WooCommerce')->placeholder('—'),
                TextEntry::make('type')->label('Tip')->formatStateUsing(fn ($state) => $state === 'variable' ? 'Cu variante' : 'Simplu'),
                TextEntry::make('price_range')->label('Interval de preț (din variante)')
                    ->state(fn (?Product $record) => $record && $record->min_price_minor ? Money::format($record->min_price_minor).($record->max_price_minor !== $record->min_price_minor ? ' – '.Money::format($record->max_price_minor) : '') : '—'),
            ])->hiddenOn('create'),
            Select::make('type')->options(['simple' => 'Simplu', 'variable' => 'Cu variante'])->default('simple')->required()->visibleOn('create'),
        ])->columns(1);
    }
}
