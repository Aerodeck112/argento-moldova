<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\Quality;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Editorul paginii „Calitate”. Pagina nu poate fi publicată cât timp mai conține texte marcate [de completat]. */
class QualityPage extends Page
{
    protected string $view = 'filament.pages.quality-page';

    protected static string|\UnitEnum|null $navigationGroup = 'Conținut';

    protected static ?string $navigationLabel = 'Pagina „Calitate”';

    protected static ?string $title = 'Pagina „Calitate”: de ce Argento';

    protected static ?int $navigationSort = 9;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function mount(): void
    {
        $this->form->fill(Quality::data());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Publicare')->schema([
                Toggle::make('published')->label('Pagina este publică')->helperText('Publicați numai după ce fiecare afirmație de mai jos este adevărată și poate fi dovedită cu un document.'),
            ]),
            Section::make('Antet')->schema([
                TextInput::make('title')->label('Titlu')->required()->maxLength(90),
                Textarea::make('intro')->label('Introducere')->required()->rows(3)->maxLength(600),
            ]),
            Section::make('Argumente')->description('De la două la șase argumente scurte. Scrieți cifre măsurate, nu comparații cu alte firme.')->schema([
                Repeater::make('points')->hiddenLabel()->minItems(2)->maxItems(6)->reorderable()->addActionLabel('Adaugă argument')->schema([
                    TextInput::make('title')->label('Titlu')->required()->maxLength(60),
                    Textarea::make('text')->label('Text')->required()->rows(2)->maxLength(500),
                ]),
            ]),
            Section::make('Date despre produse')->description('Rândurile fără valoare nu apar pe pagină.')->schema([
                Repeater::make('specs')->hiddenLabel()->maxItems(10)->reorderable()->addActionLabel('Adaugă rând')->columns(2)->schema([
                    TextInput::make('label')->label('Caracteristică')->maxLength(80),
                    TextInput::make('value')->label('Valoare')->maxLength(200),
                ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $new = ['published' => (bool) $d['published'], 'title' => trim($d['title']), 'intro' => trim($d['intro']),
            'points' => array_values(array_map(fn ($p) => ['title' => trim($p['title']), 'text' => trim($p['text'])], $d['points'] ?? [])),
            'specs' => array_values(array_map(fn ($s) => ['label' => trim((string) ($s['label'] ?? '')), 'value' => trim((string) ($s['value'] ?? ''))], $d['specs'] ?? []))];
        $bad = Quality::unfinished($new);
        if ($new['published'] && $bad) {
            $new['published'] = false;
            $this->data['published'] = false;
            Notification::make()->title('Salvat ca ciornă, nepublicat')->body('Mai sunt texte marcate „[de completat”: '.implode(', ', $bad).'.')->warning()->persistent()->send();
        } else {
            Notification::make()->title($new['published'] ? 'Pagina este publică.' : 'Salvat ca ciornă.')->success()->send();
        }
        $old = Setting::get('quality', []);
        Setting::put('quality', $new);
        AuditLog::record('settings.quality', null, ['published' => $old['published'] ?? false], ['published' => $new['published']]);
    }
}
