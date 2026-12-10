<?php

namespace App\Filament\Pages;

use App\Domain\Support\Money;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\OrderService;
use App\Services\ShippingService;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Setări comerciale. Datele bancare pot fi completate și de contabilitate; restul numai de administrator.
 * Fiecare salvare intră în jurnalul de modificări cu valorile vechi și noi.
 */
class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Livrare și plată';

    protected static ?string $navigationLabel = 'Setări comerciale';

    protected static ?string $title = 'Setări comerciale';

    protected static ?int $navigationSort = 9;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'accountant'], true);
    }

    public function mount(): void
    {
        $mdl = fn ($v) => $v === null ? null : number_format($v / 100, 2, '.', '');
        $pct = fn ($v) => $v === null || $v === '' ? null : rtrim(rtrim(number_format($v / 100, 2, '.', ''), '0'), '.');
        $ship = Setting::get('shipping', []);
        $th = Setting::get('wholesale_thresholds', []);
        $this->form->fill([
            'company' => Setting::get('company', []),
            'bank' => Setting::get('bank_transfer', []) + ['confirm' => false],
            'payments' => Setting::get('payments', ['cod_enabled' => true]),
            'shipping' => ['free_threshold' => $mdl($ship['free_threshold_minor'] ?? 3000000), 'threshold_inclusive' => (int) ($ship['threshold_inclusive'] ?? false), 'pickup_fee' => $mdl($ship['pickup_fee_minor'] ?? 0)],
            'wholesale' => [
                'active' => (bool) ($th['active'] ?? false), 'inclusive' => (int) ($th['inclusive'] ?? true), 'basis' => $th['basis'] ?? 'per_order', 'stacking' => $th['stacking'] ?? 'cumulative',
                'tiers' => array_map(fn ($t) => ['min' => $mdl($t['min_minor']), 'percent' => $pct($t['bp'] ?? null)], $th['tiers'] ?? []),
            ],
            'stock' => Setting::get('stock', ['max_age_minutes' => 180, 'stale_policy' => 'verify']),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $admin = auth()->user()->isAdmin();

        return $schema->statePath('data')->components([
            Section::make('Transfer bancar')->columns(2)
                ->description('Metoda rămâne blocată în magazin până când toate datele sunt completate și confirmate de contabilitate. Datele apar în checkout, în confirmare și în e-mail, împreună cu referința comenzii.')
                ->schema([
                    TextInput::make('bank.beneficiary')->label('Beneficiar')->maxLength(160),
                    TextInput::make('bank.idno')->label('IDNO beneficiar')->regex('/^\d{13}$/')->validationMessages(['regex' => 'IDNO are exact 13 cifre.']),
                    TextInput::make('bank.bank')->label('Banca (și codul băncii)')->maxLength(160),
                    TextInput::make('bank.iban')->label('IBAN')->maxLength(34)->helperText('Format Republica Moldova: MD + 22 de caractere. Se verifică cifra de control.'),
                    Checkbox::make('bank.confirm')->label('Confirm că datele au fost verificate cu documentele băncii')->columnSpanFull(),
                    Toggle::make('bank.enabled')->label('Transfer bancar activ în magazin')->columnSpanFull(),
                ]),
            Section::make('Firmă și contact')->columns(2)->visible($admin)->schema([
                TextInput::make('company.name')->label('Denumire')->required(),
                TextInput::make('company.idno')->label('IDNO')->regex('/^\d{13}$/'),
                TextInput::make('company.address')->label('Adresă')->columnSpanFull(),
                TextInput::make('company.phone')->label('Telefon'),
                TextInput::make('company.email')->label('E-mail public')->email(),
                TextInput::make('company.orders_email')->label('E-mail intern pentru comenzi noi')->email(),
                TextInput::make('company.schedule')->label('Program')->helperText('Apare în pagina de contact și în datele structurate numai dacă este completat.'),
                TextInput::make('company.lat')->label('Latitudine')->numeric(),
                TextInput::make('company.lng')->label('Longitudine')->numeric(),
                Toggle::make('payments.cod_enabled')->label('Numerar la livrare / la ridicare activ')->columnSpanFull(),
            ]),
            Section::make('Livrare')->columns(3)->visible($admin)
                ->description('Tarifele pe zone și localitățile se editează în „Zone de livrare” și „Localități”. Orice modificare publică o versiune nouă de reguli; comenzile existente păstrează versiunea cu care au fost calculate.')
                ->schema([
                    TextInput::make('shipping.free_threshold')->label('Prag transport gratuit')->numeric()->minValue(0)->required()->suffix('MDL'),
                    Select::make('shipping.threshold_inclusive')->label('La valoarea exactă a pragului')->required()
                        ->options([0 => 'se plătește tariful zonei (prag strict: „depășește”)', 1 => 'transportul este gratuit (prag inclusiv)']),
                    TextInput::make('shipping.pickup_fee')->label('Cost ridicare din depozit')->numeric()->minValue(0)->required()->suffix('MDL'),
                ]),
            Section::make('Praguri angro la ridicare din depozit')->columns(2)->visible($admin)
                ->description('Se aplică firmelor marcate „angro cu ridicare”, numai la comenzile cu ridicare. Pragurile rămân inactive până când toate procentele sunt completate și decizia comercială este validată.')
                ->schema([
                    Repeater::make('wholesale.tiers')->label('Praguri')->columns(2)->columnSpanFull()->minItems(1)->addActionLabel('Adaugă prag')->reorderable(false)->schema([
                        TextInput::make('min')->label('De la')->numeric()->minValue(1)->required()->suffix('MDL'),
                        TextInput::make('percent')->label('Discount')->numeric()->minValue(0)->maxValue(100)->suffix('%')->placeholder('necompletat'),
                    ]),
                    Select::make('wholesale.inclusive')->label('La valoarea exactă a pragului')->options([1 => 'pragul este atins (inclusiv)', 0 => 'pragul nu este atins (strict)'])->required(),
                    Select::make('wholesale.stacking')->label('Relația cu discountul din contract')->required()
                        ->options(['cumulative' => 'se adaugă peste prețul de contract', 'best_of' => 'se aplică cel mai avantajos dintre cele două']),
                    Select::make('wholesale.basis')->label('Baza de calcul')->required()->columnSpanFull()
                        ->options(['per_order' => 'pe fiecare comandă (valoarea eligibilă înainte de discountul de prag)'])
                        ->helperText('Varianta „volum cumulat pe perioadă” cere perioada, tratarea retururilor și regularizarea; este descrisă în documentul de decizii și nu este activă.'),
                    Toggle::make('wholesale.active')->label('Praguri active')->columnSpanFull(),
                ]),
            Section::make('Stoc')->columns(2)->visible($admin)
                ->description('Stocul vine din 1C. Dacă ultima sincronizare este mai veche decât limita, magazinul arată starea și aplică politica aleasă; lipsa răspunsului din 1C nu pune niciodată stocul pe zero.')
                ->schema([
                    TextInput::make('stock.max_age_minutes')->label('Sincronizare considerată veche după')->numeric()->minValue(5)->required()->suffix('minute'),
                    Select::make('stock.stale_policy')->label('Când sincronizarea este veche')->required()
                        ->options(['verify' => 'comanda se acceptă și merge la verificare', 'block' => 'comanda nu se acceptă']),
                ]),
        ]);
    }

    public static function ibanValid(string $iban): bool
    {
        $iban = strtoupper(preg_replace('/\s+/', '', $iban));
        if (! preg_match('/^MD\d{2}[A-Z0-9]{20}$/', $iban)) {
            return false;
        }
        $num = '';
        foreach (str_split(substr($iban, 4).substr($iban, 0, 4)) as $ch) {
            $num .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
        }
        $mod = 0;
        foreach (str_split($num) as $d) {
            $mod = ($mod * 10 + (int) $d) % 97;
        }

        return $mod === 1;
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $user = auth()->user();
        $changes = [];
        $put = function (string $key, array $value) use (&$changes) {
            $old = Setting::get($key, []);
            if ($old != $value) {
                $changes[$key] = [$old, $value];
                Setting::put($key, $value);
            }
        };

        // ——— transfer bancar ———
        $old = Setting::get('bank_transfer', []);
        $bank = ['beneficiary' => trim((string) ($d['bank']['beneficiary'] ?? '')), 'idno' => trim((string) ($d['bank']['idno'] ?? '')), 'bank' => trim((string) ($d['bank']['bank'] ?? '')),
            'iban' => strtoupper(preg_replace('/\s+/', '', (string) ($d['bank']['iban'] ?? ''))), 'enabled' => (bool) ($d['bank']['enabled'] ?? false)];
        if ($bank['iban'] !== '' && ! self::ibanValid($bank['iban'])) {
            throw ValidationException::withMessages(['data.bank.iban' => 'IBAN invalid: verificați lungimea (24 de caractere, începe cu MD) și cifra de control.']);
        }
        $dataChanged = array_diff_key($bank, ['enabled' => 1]) != array_intersect_key($old, array_flip(['beneficiary', 'idno', 'bank', 'iban']));
        if ($dataChanged || empty($old['validated_by'])) {
            $bank['validated_by'] = ! empty($d['bank']['confirm']) && OrderService::bankReady($bank) ? $user->id : null;
            $bank['validated_at'] = $bank['validated_by'] ? now()->toDateTimeString() : null;
        } else {
            $bank['validated_by'] = $old['validated_by'];
            $bank['validated_at'] = $old['validated_at'] ?? null;
        }
        if ($bank['enabled'] && (! OrderService::bankReady($bank) || ! $bank['validated_by'])) {
            throw ValidationException::withMessages(['data.bank.enabled' => 'Metoda nu poate fi activată: completați beneficiarul, IDNO, banca și IBAN și bifați confirmarea verificării.']);
        }
        $put('bank_transfer', $bank);

        if ($user->isAdmin()) {
            $put('company', array_map(fn ($v) => $v === '' ? null : $v, $d['company']));
            $put('payments', ['cod_enabled' => (bool) $d['payments']['cod_enabled']]);
            $put('shipping', ['free_threshold_minor' => Money::fromDecimal($d['shipping']['free_threshold']), 'threshold_inclusive' => (bool) $d['shipping']['threshold_inclusive'], 'pickup_fee_minor' => Money::fromDecimal($d['shipping']['pickup_fee'])]);

            $tiers = collect($d['wholesale']['tiers'])->map(fn ($t) => ['min_minor' => Money::fromDecimal($t['min']), 'bp' => ($t['percent'] ?? '') === '' || $t['percent'] === null ? null : (int) round(((float) $t['percent']) * 100)])
                ->sortBy('min_minor')->values()->all();
            if (count(array_unique(array_column($tiers, 'min_minor'))) !== count($tiers)) {
                throw ValidationException::withMessages(['data.wholesale.tiers' => 'Două praguri nu pot avea aceeași valoare.']);
            }
            $bps = array_column($tiers, 'bp');
            if ($d['wholesale']['active'] && in_array(null, $bps, true)) {
                throw ValidationException::withMessages(['data.wholesale.active' => 'Pragurile nu pot fi activate cât timp există procente necompletate.']);
            }
            $filled = array_values(array_filter($bps, fn ($b) => $b !== null));
            $sorted = $filled;
            sort($sorted);
            if ($filled !== $sorted) {
                throw ValidationException::withMessages(['data.wholesale.tiers' => 'Un prag mai mare nu poate avea un discount mai mic decât pragul anterior.']);
            }
            $put('wholesale_thresholds', ['active' => (bool) $d['wholesale']['active'], 'inclusive' => (bool) $d['wholesale']['inclusive'], 'basis' => $d['wholesale']['basis'], 'stacking' => $d['wholesale']['stacking'], 'tiers' => $tiers]);
            $put('stock', ['max_age_minutes' => (int) $d['stock']['max_age_minutes'], 'stale_policy' => $d['stock']['stale_policy']]);
        }

        foreach ($changes as $key => [$before, $after]) {
            AuditLog::record('settings.'.$key, null, $before, $after);
        }
        $msg = $changes === [] ? 'Nicio modificare.' : 'Setări salvate: '.implode(', ', array_keys($changes)).'.';
        if (isset($changes['shipping'])) {
            $v = app(ShippingService::class)->publish('Setări modificate de '.$user->name);
            $msg .= " Reguli de livrare: versiunea {$v->version}.";
        }
        Notification::make()->title($msg)->success()->send();
        $this->mount();
    }
}
