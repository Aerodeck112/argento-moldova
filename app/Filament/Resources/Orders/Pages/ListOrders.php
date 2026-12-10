<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        $tab = fn (string $label, \Closure $scope, bool $badge = true) => Tab::make($label)
            ->modifyQueryUsing($scope)
            ->badge($badge ? fn () => $scope(Order::query())->count() ?: null : null);

        $tabs = [
            'approval' => $tab('De aprobat', fn (Builder $query) => $query->whereIn('approval_status', ['pending', 'recheck'])->where('status', 'awaiting_approval')),
            'quote' => $tab('Ofertă transport', fn (Builder $query) => $query->where('status', 'awaiting_quote')),
            'new' => $tab('Noi', fn (Builder $query) => $query->where('status', 'new')),
            'queue' => $tab('Coada contabilei', fn (Builder $query) => $query->whereIn('accounting_status', ['approved', 'to_pick'])),
            'errors' => $tab('Erori de mapare', fn (Builder $query) => $query->where('accounting_status', 'mapping_error')),
            'sent' => $tab('Trimise / în 1C', fn (Builder $query) => $query->whereIn('accounting_status', ['sent', 'confirmed_1c', 'invoiced_partial']), false),
            'done' => $tab('Facturate integral', fn (Builder $query) => $query->where('accounting_status', 'invoiced_full'), false),
            'all' => Tab::make('Toate'),
        ];
        if (auth()->user()->isAccountant()) {
            unset($tabs['approval'], $tabs['quote'], $tabs['new']);
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return auth()->user()->isAccountant() ? 'queue' : 'all';
    }
}
