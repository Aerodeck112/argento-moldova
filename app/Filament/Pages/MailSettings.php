<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\MailSetup;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;

/**
 * Setările de expediere a emailurilor (SMTP). Parola se păstrează criptată și nu este afișată niciodată înapoi.
 */
class MailSettings extends Page
{
    protected string $view = 'filament.pages.mail-settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Setări email (SMTP)';

    protected static ?string $title = 'Setări email (SMTP)';

    protected static ?int $navigationSort = 7;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function mount(): void
    {
        $s = MailSetup::settings();
        $this->form->fill([
            'host' => $s['host'] ?? null, 'port' => $s['port'] ?? 465, 'encryption' => $s['encryption'] ?? 'ssl', 'username' => $s['username'] ?? null, 'password' => null,
            'from_address' => $s['from_address'] ?? null, 'from_name' => $s['from_name'] ?? null, 'campaign_batch' => $s['campaign_batch'] ?? 40,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $has = MailSetup::password() !== null;

        return $schema->statePath('data')->components([
            Section::make('Server de expediere')->columns(2)
                ->description('Datele contului de email din cPanel (Email Accounts → Connect Devices) sau ale unui serviciu SMTP. Dacă lăsați gazda necompletată, emailurile pleacă prin serviciul de email al găzduirii.')
                ->schema([
                    TextInput::make('host')->label('Gazdă SMTP')->maxLength(190)->placeholder('mail.argento.md'),
                    TextInput::make('port')->label('Port')->numeric()->minValue(1)->maxValue(65535)->required(),
                    Select::make('encryption')->label('Criptare')->options(['ssl' => 'SSL/TLS (de obicei portul 465)', 'tls' => 'STARTTLS (de obicei portul 587)', 'none' => 'Fără criptare (nerecomandat)'])->required()->native(false),
                    TextInput::make('username')->label('Utilizator')->maxLength(190)->placeholder('office@argento.md')->autocomplete('off'),
                    TextInput::make('password')->label('Parolă')->password()->maxLength(190)->autocomplete('new-password')->columnSpanFull()
                        ->helperText($has ? 'O parolă este salvată. Lăsați gol ca să o păstrați; scrieți una nouă ca să o înlocuiți.' : 'Nicio parolă salvată.'),
                ]),
            Section::make('Expeditor')->columns(2)->schema([
                TextInput::make('from_address')->label('Adresa expeditorului')->email()->maxLength(190)->placeholder('office@argento.md')->helperText('Trebuie să fie o adresă a domeniului, altfel mesajele pot ajunge în spam.'),
                TextInput::make('from_name')->label('Numele expeditorului')->maxLength(120)->placeholder('Argento Moldova'),
            ]),
            Section::make('Campanii')->schema([
                TextInput::make('campaign_batch')->label('Emailuri de campanie trimise la o rulare (la 5 minute)')->numeric()->minValue(1)->maxValue(500)->required()
                    ->helperText('Găzduirile partajate limitează numărul de emailuri pe oră. 40 la 5 minute înseamnă cel mult 480 pe oră; verificați limita contului.'),
            ]),
        ]);
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $old = MailSetup::settings();
        $new = [
            'host' => trim((string) ($d['host'] ?? '')) ?: null, 'port' => (int) $d['port'], 'encryption' => $d['encryption'], 'username' => trim((string) ($d['username'] ?? '')) ?: null,
            'password' => ($d['password'] ?? '') !== '' ? Crypt::encryptString($d['password']) : ($old['password'] ?? null),
            'from_address' => trim((string) ($d['from_address'] ?? '')) ?: null, 'from_name' => trim((string) ($d['from_name'] ?? '')) ?: null, 'campaign_batch' => (int) $d['campaign_batch'],
        ];
        Setting::put('smtp', $new);
        // în jurnal nu intră parola, doar faptul că s-a schimbat
        $mask = fn (array $a) => array_merge(array_diff_key($a, ['password' => 1]), ['password' => empty($a['password']) ? 'fără' : 'setată']);
        AuditLog::record('settings.smtp', null, $mask($old), $mask($new) + ['password_changed' => ($d['password'] ?? '') !== '']);
        MailSetup::apply();
        $this->data['password'] = null;
        Notification::make()->title('Setările de email au fost salvate.')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Trimite email de probă')->icon('heroicon-o-paper-airplane')
                ->modalDescription('Mesajul pleacă imediat, cu setările salvate, chiar dacă site-ul este în staging. Salvați întâi modificările.')
                ->schema([TextInput::make('to')->label('Către')->email()->required()->default(fn () => auth()->user()->email)])
                ->action(function (array $data) {
                    MailSetup::apply();
                    $err = MailSetup::test($data['to']);
                    AuditLog::record('settings.smtp_test', null, null, ['to' => $data['to'], 'ok' => $err === null]);
                    $err === null
                        ? Notification::make()->title('Serverul a acceptat mesajul')->body('Verificați căsuța '.$data['to'].' (și dosarul Spam).')->success()->persistent()->send()
                        : Notification::make()->title('Trimiterea a eșuat')->body($err)->danger()->persistent()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return ['mailer' => config('mail.default'), 'from' => config('mail.from.address'), 'staging' => (bool) config('argento.staging'), 'host' => config('mail.mailers.smtp.host')];
    }
}
