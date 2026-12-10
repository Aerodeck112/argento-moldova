<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('search_text', 'like', '%'.\App\Domain\Catalog\SearchNormalizer::normalize($search).'%')))->sortable()->wrap(),
                TextColumn::make('brand.name')->sortable(),
                TextColumn::make('primaryCategory.name')->label('Categorie')->toggleable(),
                TextColumn::make('variants_count')->counts('variants')->label('Variante')->sortable(),
                TextColumn::make('min_price_minor')->label('Preț de la')->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ['draft' => 'Ciornă', 'published' => 'Publicat', 'archived' => 'Arhivat'][$state] ?? $state)
                    ->color(fn ($state) => ['published' => 'success', 'draft' => 'gray', 'archived' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('updated_at')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('brand_id')->relationship('brand', 'name')->label('Marcă'),
                SelectFilter::make('status')->options(['draft' => 'Ciornă', 'published' => 'Publicat', 'archived' => 'Arhivat']),
                TernaryFilter::make('fara_pret')->label('Fără preț')->queries(true: fn ($q) => $q->whereHas('variants', fn ($v) => $v->whereNull('price_minor')), false: fn ($q) => $q->whereDoesntHave('variants', fn ($v) => $v->whereNull('price_minor'))),
                TernaryFilter::make('fara_sku')->label('Variante fără SKU')->queries(true: fn ($q) => $q->whereHas('variants', fn ($v) => $v->whereNull('sku')), false: fn ($q) => $q->whereDoesntHave('variants', fn ($v) => $v->whereNull('sku'))),
            ])
            ->recordActions([
                Action::make('preview')->label('Previzualizare')->icon('heroicon-o-eye')->url(fn (Product $record) => $record->url(), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->defaultSort('name');
    }
}
