<?php

namespace App\Filament\Pages;

use App\Services\SalesReport;
use Filament\Pages\Page;

/** Tabloul de vânzări: unde se vinde, cine vinde, cine nu a mai comandat. */
class SalesBoard extends Page
{
    protected string $view = 'filament.pages.sales-board';

    protected static string|\UnitEnum|null $navigationGroup = 'Comenzi';

    protected static ?string $navigationLabel = 'Tablou de vânzări';

    protected static ?string $title = 'Tablou de vânzări';

    protected static ?int $navigationSort = 0;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    public int $days = 30;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'accountant'], true);
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, [7, 30, 90, 365], true) ? $days : 30;
    }

    protected function getViewData(): array
    {
        return ['r' => app(SalesReport::class)->build($this->days)];
    }
}
