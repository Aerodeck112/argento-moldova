<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\ChatLog;
use App\Models\Setting;
use App\Services\Ai\Claude;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;

/** Cheia Claude API și comutatoarele pentru asistentul de pe site și pentru prospectarea AI. */
class AiSettings extends Page
{
    protected string $view = 'filament.pages.ai-settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Asistent AI';

    protected static ?string $title = 'Asistent AI: chat pe site și prospectare';

    protected static ?int $navigationSort = 8;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function mount(): void
    {
        $s = Claude::settings();
        $this->form->fill([
            'api_key' => null, 'model' => Claude::model(), 'chat_enabled' => (bool) ($s['chat_enabled'] ?? false), 'chat_daily_limit' => $s['chat_daily_limit'] ?? 500,
            'prospect_enabled' => (bool) ($s['prospect_enabled'] ?? false), 'prospect_max_results' => $s['prospect_max_results'] ?? 25,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Cont Claude API')->columns(2)
                ->description('Cheia se obține din Claude Console (platform.claude.com → API keys). Consumul se plătește direct către Anthropic, în contul dumneavoastră. Cheia se păstrează criptată și nu ajunge în browserul vizitatorilor.')
                ->schema([
                    TextInput::make('api_key')->label('Cheie API')->password()->maxLength(300)->autocomplete('new-password')
                        ->helperText(Claude::configured() ? 'O cheie este salvată. Lăsați gol ca să o păstrați.' : 'Nicio cheie salvată: asistentul și prospectarea sunt oprite.'),
                    Select::make('model')->label('Model')->options(Claude::MODELS)->required()->native(false)->helperText('Modelul recomandat dă cele mai bune răspunsuri. Cele mai ieftine costă mai puțin pe conversație.'),
                ]),
            Section::make('Chat pe site')->columns(2)
                ->description('Fereastra de chat apare pe toate paginile magazinului. Asistentul caută în catalog și citește paginile de informații. Nu vede comenzi, facturi sau condiții B2B și nu poate plasa comenzi.')
                ->schema([
                    Toggle::make('chat_enabled')->label('Chat activ pe site'),
                    TextInput::make('chat_daily_limit')->label('Limită de mesaje pe zi')->numeric()->minValue(20)->maxValue(100000)->required()->helperText('Plafon de siguranță pentru cost: după atingerea lui, asistentul îndrumă vizitatorii către telefon.'),
                ]),
            Section::make('Prospectare B2B cu AI')->columns(2)
                ->description('AI caută pe web firme dintr-un raion și un sector și le pune în Radar ca neverificate, cu pagina-sursă. Nu contactează pe nimeni.')
                ->schema([
                    Toggle::make('prospect_enabled')->label('Prospectare AI activă'),
                    TextInput::make('prospect_max_results')->label('Firme cel mult pe o căutare')->numeric()->minValue(5)->maxValue(60)->required(),
                ]),
        ]);
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $old = Claude::settings();
        $new = [
            'api_key' => ($d['api_key'] ?? '') !== '' ? Crypt::encryptString(trim($d['api_key'])) : ($old['api_key'] ?? null),
            'model' => $d['model'], 'chat_enabled' => (bool) $d['chat_enabled'], 'chat_daily_limit' => (int) $d['chat_daily_limit'],
            'prospect_enabled' => (bool) $d['prospect_enabled'], 'prospect_max_results' => (int) $d['prospect_max_results'],
        ];
        Setting::put('ai', $new);
        $mask = fn (array $a) => array_merge(array_diff_key($a, ['api_key' => 1]), ['api_key' => empty($a['api_key']) ? 'fără' : 'setată']);
        AuditLog::record('settings.ai', null, $mask($old), $mask($new) + ['key_changed' => ($d['api_key'] ?? '') !== '']);
        $this->data['api_key'] = null;
        $warn = ($new['chat_enabled'] || $new['prospect_enabled']) && empty($new['api_key']);
        Notification::make()->title($warn ? 'Salvat, dar lipsește cheia API: funcțiile rămân oprite.' : 'Setările AI au fost salvate.')->{$warn ? 'warning' : 'success'}()->send();
    }

    protected function getViewData(): array
    {
        $since = now()->subDays(30);

        return [
            'today' => ChatLog::query()->where('created_at', '>=', now()->startOfDay())->count(),
            'month' => ChatLog::query()->where('created_at', '>=', $since)->count(),
            'tokens' => ChatLog::query()->where('created_at', '>=', $since)->selectRaw('coalesce(sum(input_tokens),0) i, coalesce(sum(output_tokens),0) o')->first(),
            'failed' => ChatLog::query()->where('created_at', '>=', $since)->where('outcome', '!=', 'ok')->count(),
            'last' => ChatLog::query()->latest('id')->limit(25)->get(),
        ];
    }
}
