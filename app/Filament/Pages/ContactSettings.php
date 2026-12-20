<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\Contact;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Butonul „Contact rapid” de pe site: WhatsApp, Facebook, Instagram. Telefonul vine din datele firmei. */
class ContactSettings extends Page
{
    protected string $view = 'filament.pages.contact-settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Contact rapid';

    protected static ?string $title = 'Contact rapid (WhatsApp, Facebook, Instagram)';

    protected static ?int $navigationSort = 8;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function mount(): void
    {
        $c = Setting::get('contact', []);
        $this->form->fill(['dock' => $c['dock'] ?? true, 'whatsapp' => $c['whatsapp'] ?? null, 'facebook' => $c['facebook'] ?? null, 'instagram' => $c['instagram'] ?? null]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Canale')->columns(2)->description('Un canal fără adresă nu apare pe site. „Solicită o ofertă” și telefonul firmei apar întotdeauna; asistentul apare dacă este pornit în setările AI.')->schema([
                Toggle::make('dock')->label('Afișează butonul „Contact rapid” pe site')->columnSpanFull(),
                TextInput::make('whatsapp')->label('Număr WhatsApp')->placeholder('+37361206767')->maxLength(20)->regex('/^\+?[0-9 ]{8,20}$/')
                    ->validationMessages(['regex' => 'Scrieți numărul în format internațional, de exemplu +37361206767.'])
                    ->helperText('Numărul trebuie să aibă WhatsApp instalat (ideal WhatsApp Business).')->columnSpanFull(),
                TextInput::make('facebook')->label('Pagina de Facebook')->placeholder('https://www.facebook.com/…')->maxLength(255)
                    ->rule(fn () => function ($attr, $value, $fail) {
                        if (filled($value) && ! Contact::social($value, ['facebook.com', 'fb.com', 'm.me'])) {
                            $fail('Lipiți adresa completă a paginii, care începe cu https://www.facebook.com/');
                        }
                    }),
                TextInput::make('instagram')->label('Pagina de Instagram')->placeholder('https://www.instagram.com/…')->maxLength(255)
                    ->rule(fn () => function ($attr, $value, $fail) {
                        if (filled($value) && ! Contact::social($value, ['instagram.com'])) {
                            $fail('Lipiți adresa completă a paginii, care începe cu https://www.instagram.com/');
                        }
                    }),
            ]),
        ]);
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $old = Setting::get('contact', []);
        $new = ['dock' => (bool) $d['dock'], 'whatsapp' => trim((string) ($d['whatsapp'] ?? '')) ?: null, 'facebook' => trim((string) ($d['facebook'] ?? '')) ?: null, 'instagram' => trim((string) ($d['instagram'] ?? '')) ?: null];
        Setting::put('contact', $new);
        AuditLog::record('settings.contact', null, $old, $new);
        Notification::make()->title('Salvat. Verificați butonul pe site.')->success()->send();
    }

    protected function getViewData(): array
    {
        return ['ch' => Contact::channels()];
    }
}
