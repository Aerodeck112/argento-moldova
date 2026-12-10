<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Domain\Support\Money;
use App\Models\Order;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Număr')->searchable()->fontFamily('mono')->weight('bold'),
                TextColumn::make('placed_at')->label('Data')->dateTime('d.m.Y H:i', 'Europe/Chisinau')->sortable(),
                TextColumn::make('client')->label('Client')->state(fn (Order $r) => $r->company?->name ?? $r->customer_name)
                    ->description(fn (Order $r) => $r->company_id ? trim('IDNO '.$r->company?->idno.' · '.$r->outlet?->name, ' ·') : $r->customer_phone)
                    ->searchable(['customer_name', 'customer_phone']),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => Order::STATUS_LABELS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'awaiting_approval', 'awaiting_quote' => 'warning', 'cancelled', 'rejected' => 'danger',
                        'completed', 'shipped', 'ready_for_pickup' => 'success', default => 'gray',
                    }),
                TextColumn::make('accounting_status')->label('Contabilitate')->badge()->placeholder('—')
                    ->formatStateUsing(fn ($state) => Order::ACCOUNTING_LABELS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'mapping_error' => 'danger', 'approved', 'to_pick' => 'warning', 'invoiced_full', 'confirmed_1c' => 'success', default => 'gray' }),
                TextColumn::make('total')->label('Total')->state(fn (Order $r) => $r->total_minor === null ? 'transport de stabilit' : Money::format($r->total_minor))->alignEnd(),
                TextColumn::make('pay')->label('Plată')->state(fn (Order $r) => ['cod' => 'La livrare', 'bank_transfer' => 'Transfer', 'term' => 'Termen '.$r->payment_term_days.' zile'][$r->payment_method] ?? $r->payment_method),
                TextColumn::make('delivery_method')->label('Livrare')->formatStateUsing(fn ($state, Order $r) => $state === 'pickup' ? 'Ridicare' : trim($r->locality_name.', '.$r->district, ', ')),
                TextColumn::make('onec_ref')->label('Nr. 1C')->placeholder('—')->searchable()->toggleable(),
                TextColumn::make('channel')->label('Canal')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Stare')->options(Order::STATUS_LABELS),
                SelectFilter::make('accounting_status')->label('Contabilitate')->options(Order::ACCOUNTING_LABELS),
                SelectFilter::make('payment_method')->label('Plată')->options(['cod' => 'La livrare', 'bank_transfer' => 'Transfer bancar', 'term' => 'La termen']),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('company:id,name,idno', 'outlet:id,name'))
            ->recordActions([EditAction::make()->label('Deschide')->icon('heroicon-o-arrow-right')])
            ->defaultSort('id', 'desc');
    }
}
