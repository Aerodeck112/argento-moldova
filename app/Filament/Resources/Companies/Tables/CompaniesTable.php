<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Models\Company;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public const STATUS = ['pending' => 'În așteptare', 'approved' => 'Aprobată', 'rejected' => 'Refuzată', 'suspended' => 'Suspendată'];

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('idno')->label('IDNO')->searchable()->fontFamily('mono'),
                TextColumn::make('status')->label('Client')->badge()->formatStateUsing(fn ($state) => self::STATUS[$state] ?? $state)
                    ->color(fn ($state) => ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger', 'suspended' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('terms_state')->label('Condiții')->state(function (Company $r) {
                    $pending = $r->terms->firstWhere('status', 'pending');
                    $active = $r->activeTerms();

                    return ($active ? "v{$active->version}: {$active->payment_term_days} zile" : 'fără condiții aprobate').($pending ? ' · cerere în așteptare' : '');
                })->color(fn (Company $r) => $r->terms->firstWhere('status', 'pending') ? 'warning' : null),
                TextColumn::make('outlets_count')->counts('outlets')->label('Puncte'),
                TextColumn::make('agent.name')->label('Agent')->placeholder('—'),
                TextColumn::make('onec_partner_id')->label('ID 1C')->placeholder('lipsește')->fontFamily('mono'),
                IconColumn::make('pickup_wholesale')->label('Angro ridicare')->boolean(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('terms', 'agent:id,name'))
            ->filters([SelectFilter::make('status')->options(self::STATUS)])
            ->recordActions([EditAction::make()])
            ->defaultSort('name');
    }
}
