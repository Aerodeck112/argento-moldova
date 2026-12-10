<?php

namespace App\Filament\Resources\PartnerRequests\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartnerRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference')
                    ->searchable(),
                TextColumn::make('locale')
                    ->searchable(),
                TextColumn::make('business_type')
                    ->searchable(),
                TextColumn::make('company_name')
                    ->searchable(),
                TextColumn::make('legal_form')
                    ->searchable(),
                TextColumn::make('fiscal_code')
                    ->searchable(),
                TextColumn::make('years_active')
                    ->searchable(),
                TextColumn::make('district')
                    ->searchable(),
                TextColumn::make('locality')
                    ->searchable(),
                TextColumn::make('address')
                    ->searchable(),
                TextColumn::make('stores_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('website')
                    ->searchable(),
                TextColumn::make('partnership_type')
                    ->searchable(),
                TextColumn::make('monthly_volume')
                    ->searchable(),
                IconColumn::make('needs_display')
                    ->boolean(),
                TextColumn::make('current_suppliers')
                    ->searchable(),
                TextColumn::make('contact_name')
                    ->searchable(),
                TextColumn::make('contact_role')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('source')
                    ->searchable(),
                TextColumn::make('consent_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('company_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('assigned_to')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
