<?php

namespace App\Filament\Pages;

use App\Services\Assortment;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Păstrează pe site doar produsele din lista de stoc. Întâi arată comparația; schimbă ceva numai la „Aplică”. */
class StockAssortment extends Page
{
    protected string $view = 'filament.pages.stock-assortment';

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationLabel = 'Asortiment din stoc';

    protected static ?string $title = 'Asortiment din stoc';

    protected static ?int $navigationSort = 8;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    /** Lista încărcată de administrator (cale pe discul privat); fără ea se folosește lista livrată cu aplicația. */
    public ?string $uploaded = null;

    public ?string $uploadedName = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    private function source(): array
    {
        if ($this->uploaded && Storage::disk('local')->exists($this->uploaded)) {
            return [Storage::disk('local')->path($this->uploaded), 'fișierul încărcat: '.$this->uploadedName];
        }

        return [base_path(Assortment::BUNDLED), 'lista de stoc din 22.12.2026'];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Încarcă altă listă')->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->modalDescription('Fișier Excel (.xlsx) sau CSV. Prima coloană: „denumire, cod” (ca în exportul din contabilitate) sau doar codul. Încărcarea doar arată comparația; nu schimbă nimic.')
                ->schema([FileUpload::make('file')->label('Fișier')->disk('local')->directory('assortment')->maxSize(10240)->required()->storeFileNamesIn('name')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'text/plain', 'application/vnd.ms-excel'])])
                ->action(function (array $data) {
                    try {
                        app(Assortment::class)->read(Storage::disk('local')->path($data['file']));
                        $this->uploaded = $data['file'];
                        $this->uploadedName = is_array($data['name'] ?? null) ? reset($data['name']) : ($data['name'] ?? basename($data['file']));
                    } catch (ValidationException $e) {
                        Storage::disk('local')->delete($data['file']);
                        Notification::make()->title('Fișier respins')->body(collect($e->errors())->flatten()->implode(' '))->danger()->persistent()->send();
                    } catch (\Throwable $e) {
                        Storage::disk('local')->delete($data['file']);
                        Notification::make()->title('Fișierul nu a putut fi citit')->body('Salvați-l din Excel ca .xlsx sau CSV și încercați din nou.')->danger()->persistent()->send();
                    }
                }),
            Action::make('apply')->label('Aplică lista pe site')->icon('heroicon-o-check')->color('danger')
                ->modalHeading('Scoateți de pe site tot ce nu este în listă?')
                ->modalDescription('Variantele care nu sunt în listă dispar din magazin, din căutare și din Portalul B2B; produsele rămase fără variante sunt arhivate. Nimic nu este șters din baza de date, iar operația poate fi anulată de aici.')
                ->schema([TextInput::make('confirm')->label('Scrieți APLICA pentru confirmare')->required()->in(['APLICA'])])
                ->action(function () {
                    [$path, $label] = $this->source();
                    try {
                        $a = app(Assortment::class);
                        $r = $a->apply($a->plan($a->read($path)), $label);
                        Notification::make()->title('Asortimentul a fost actualizat')
                            ->body("Variante scoase: {$r['variants_off']} · variante readuse: {$r['variants_on']} · produse arhivate: {$r['products_archived']} · categorii goale ascunse: {$r['categories_off']}")->success()->persistent()->send();
                    } catch (ValidationException $e) {
                        Notification::make()->title('Nu am schimbat nimic')->body(collect($e->errors())->flatten()->implode(' '))->danger()->persistent()->send();
                    }
                }),
            Action::make('undo')->label('Anulează ultima aplicare')->icon('heroicon-o-arrow-uturn-left')->color('gray')->requiresConfirmation()
                ->visible(fn () => ($l = \App\Models\Setting::get('assortment_last')) && empty($l['undone_at']))
                ->modalDescription('Readuce pe site exact variantele, produsele și categoriile scoase la ultima aplicare.')
                ->action(function () {
                    $r = app(Assortment::class)->undo();
                    Notification::make()->title('Aplicarea a fost anulată')->body($r ? "Variante readuse: {$r['variants']} · produse: {$r['products']} · categorii: {$r['categories']}" : 'Nu era nimic de anulat.')->success()->persistent()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        [$path, $label] = $this->source();
        $a = app(Assortment::class);
        $plan = $a->plan($a->read($path));
        $active = \App\Models\Variant::query()->where('is_active', true)->count();

        return ['plan' => $plan, 'label' => $label, 'last' => \App\Models\Setting::get('assortment_last'),
            'toRemove' => \App\Models\Variant::query()->whereIn('id', $plan['remove'])->where('is_active', true)->count(),
            'toArchive' => \App\Models\Product::query()->whereIn('id', $plan['products_gone'])->where('status', 'published')->count(),
            'active' => $active, 'published' => \App\Models\Product::query()->published()->count(),
            'gone' => \App\Models\Product::query()->whereIn('id', array_slice($plan['products_gone'], 0, 400))->where('status', 'published')->orderBy('name')->limit(60)->pluck('name')];
    }
}
