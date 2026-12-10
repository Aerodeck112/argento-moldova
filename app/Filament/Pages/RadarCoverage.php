<?php

namespace App\Filament\Pages;

use App\Models\Prospect;
use App\Models\ProspectImport;
use App\Services\RadarService;
use Filament\Pages\Page;

class RadarCoverage extends Page
{
    protected string $view = 'filament.pages.radar-coverage';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Radar — acoperire';

    protected static ?string $title = 'Radar: acoperire, surse și parcurs';

    protected static ?int $navigationSort = 2;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';

    public ?string $sector = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    protected function getViewData(): array
    {
        $radar = app(RadarService::class);
        $sector = isset(Prospect::SECTORS[$this->sector]) ? $this->sector : null;

        return [
            'coverage' => $radar->coverage($sector), 'funnel' => $radar->funnel(), 'sectors' => Prospect::SECTORS,
            'imports' => ProspectImport::query()->with('user:id,name')->latest('id')->limit(15)->get(),
            'bySource' => Prospect::query()->selectRaw('source, count(*) n, max(verified_on) verified')->groupBy('source')->orderByDesc('n')->limit(20)->get(),
        ];
    }
}
