<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Setting;
use App\Models\Variant;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Variante (articole vandabile)';

    protected static ?string $modelLabel = 'variantă';

    protected static ?string $pluralModelLabel = 'variante';

    public function form(Schema $schema): Schema
    {
        $priceBy1c = (bool) (Setting::get('onec', [])['price_sync_enabled'] ?? false);
        $syncNote = fn (?Variant $record, string $col) => $record?->{$col}
            ? 'Controlat de 1C · ultima sincronizare: '.$record->{$col}->timezone('Europe/Chisinau')->format('d.m.Y H:i')
            : 'Nesincronizat încă din 1C: valoarea provine din migrarea WooCommerce.';

        return $schema->components([
            Section::make('Identificare și unitate')->columns(3)->schema([
                TextInput::make('sku')->maxLength(64)->unique(ignoreRecord: true)->helperText('Codul exact folosit de contabilitate.'),
                TextInput::make('label')->label('Variantă / dimensiune')->maxLength(255),
                Select::make('unit')->options(['buc' => 'buc', 'set' => 'set', 'm' => 'm', 'kg' => 'kg', 'rola' => 'rolă', 'cutie' => 'cutie', 'pereche' => 'pereche'])->required()->default('buc'),
                TextInput::make('packaging')->maxLength(255),
                TextInput::make('pack_qty')->numeric()->minValue(1),
                TextInput::make('min_qty')->numeric()->minValue(1)->default(1)->required(),
                TextInput::make('qty_step')->numeric()->minValue(1)->default(1)->required(),
                TextInput::make('position')->numeric()->default(0),
                Toggle::make('is_active')->default(true)->inline(false),
            ]),
            Section::make('Preț public (MDL)')->columns(3)->schema([
                TextInput::make('price_minor')->numeric()->disabled($priceBy1c)->helperText(fn (?Variant $record) => $priceBy1c ? $syncNote($record, 'price_synced_at') : 'Copie din WooCommerce la migrare; sincronizarea cu lista de prețuri 1C se activează separat.'),
                TextInput::make('regular_price_minor')->numeric()->disabled($priceBy1c),
                TextInput::make('sale_price_minor')->numeric()->disabled($priceBy1c),
            ]),
            Section::make('Legătura cu 1C')->columns(3)->schema([
                TextInput::make('onec_id')->maxLength(64)->unique(ignoreRecord: true)->helperText('Cheia externă stabilă din nomenclatorul 1C.'),
                TextInput::make('onec_unit')->maxLength(32),
                Select::make('stock_status')->options(['in_stock' => 'În stoc', 'out_of_stock' => 'Fără stoc', 'unknown' => 'Necunoscut'])->required()
                    ->disabled(fn (?Variant $record) => (bool) $record?->stock_synced_at)->helperText(fn (?Variant $record) => $syncNote($record, 'stock_synced_at')),
            ]),
        ])->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->columns([
                TextColumn::make('sku')->searchable()->fontFamily('mono')->placeholder('lipsă'),
                TextColumn::make('label')->label('Variantă')->wrap()->searchable(),
                TextColumn::make('unit'),
                TextColumn::make('pack_qty')->placeholder('—'),
                TextColumn::make('min_qty'),
                TextColumn::make('price_minor'),
                TextColumn::make('stock_status')->badge()->formatStateUsing(fn ($state) => ['in_stock' => 'În stoc', 'out_of_stock' => 'Fără stoc', 'unknown' => 'Necunoscut'][$state] ?? $state)
                    ->color(fn ($state) => $state === 'in_stock' ? 'success' : ($state === 'out_of_stock' ? 'danger' : 'gray')),
                TextColumn::make('onec_id')->placeholder('nemapat')->fontFamily('mono'),
                TextColumn::make('stock_synced_at')->label('Sincr. 1C')->since()->placeholder('niciodată'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()])
            ->defaultSort('position');
    }
}
