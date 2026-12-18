<?php

namespace App\Filament\Pages;

use App\Models\Prospect;
use App\Models\ProspectSearch;
use App\Services\Ai\AiProspector;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;

/** Prospectare B2B cu AI: căutări pe web, pe raioane și sectoare, pentru toată Republica Moldova. */
class AiProspecting extends Page
{
    protected string $view = 'filament.pages.ai-prospecting';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Radar — prospectare AI';

    protected static ?string $title = 'Prospectare B2B cu AI';

    protected static ?int $navigationSort = 0;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    protected function getHeaderActions(): array
    {
        $districts = array_combine(config('moldova.districts'), config('moldova.districts'));
        $sectors = array_intersect_key(Prospect::SECTORS, AiProspector::SECTOR_BRIEF);

        return [
            Action::make('search')->label('Caută firme cu AI')->icon('heroicon-o-sparkles')->modalSubmitActionLabel('Pune în coadă')->visible(fn () => AiProspector::enabled())
                ->modalDescription('Fiecare raion × sector este o căutare separată. Căutările intră în coadă și rulează pe rând, câte una la fiecare rulare a cronului (5 minute). Firmele găsite apar în „Radar — prospecți” ca neverificate.')
                ->schema([
                    Toggle::make('all')->label('Toată Republica Moldova (toate raioanele și municipiile)')->live(),
                    Select::make('districts')->label('Raioane / municipii')->options($districts)->multiple()->searchable()->visible(fn (Get $get) => ! $get('all'))->required(fn (Get $get) => ! $get('all')),
                    CheckboxList::make('sectors')->label('Ce firme căutăm')->options($sectors)->columns(2)->required(),
                    Textarea::make('hint')->label('Indicații pentru căutare (opțional)')->maxLength(255)->rows(2)->placeholder('ex. doar firme cu depozit propriu; evită magazinele online fără punct fizic'),
                ])
                ->action(function (array $data) {
                    $list = ! empty($data['all']) ? array_values(array_diff(config('moldova.districts'), ['Transnistria'])) : ($data['districts'] ?? []);
                    $n = app(AiProspector::class)->queue($list, $data['sectors'], $data['hint'] ?? null, auth()->user());
                    Notification::make()->title($n ? "$n căutări puse în coadă" : 'Nicio căutare nouă')->body($n ? 'Durează aproximativ '.self::eta($n).'. Puteți închide pagina; rezultatele apar aici și în Radar.' : 'Pentru raioanele și sectoarele alese există deja căutări în așteptare.')->{$n ? 'success' : 'warning'}()->persistent()->send();
                }),
            Action::make('cancel')->label('Golește coada')->color('gray')->icon('heroicon-o-x-mark')->requiresConfirmation()
                ->visible(fn () => ProspectSearch::query()->where('status', 'queued')->exists())
                ->action(function () {
                    $n = ProspectSearch::query()->where('status', 'queued')->delete();
                    Notification::make()->title("$n căutări scoase din coadă")->success()->send();
                }),
        ];
    }

    private static function eta(int $n): string
    {
        $min = $n * 5;

        return $min < 90 ? $min.' minute' : round($min / 60, 1).' ore';
    }

    protected function getViewData(): array
    {
        return [
            'enabled' => AiProspector::enabled(),
            'queued' => ProspectSearch::query()->where('status', 'queued')->count(),
            'running' => ProspectSearch::query()->where('status', 'running')->first(),
            'searches' => ProspectSearch::query()->with('user:id,name')->latest('id')->limit(60)->get(),
            'totals' => ProspectSearch::query()->selectRaw('count(*) n, coalesce(sum(added),0) added, coalesce(sum(duplicates),0) dup, coalesce(sum(input_tokens),0) i, coalesce(sum(output_tokens),0) o')->first(),
            'unverified' => Prospect::query()->where('source', AiProspector::SOURCE)->whereNull('verified_on')->count(),
            'sectors' => Prospect::SECTORS,
        ];
    }
}
