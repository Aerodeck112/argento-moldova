<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\LocalPage;
use App\Models\Setting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Vizibilitate în toată Moldova: paginile de livrare pe raioane, codurile de verificare pentru Google și Bing
 * și lista pașilor care se fac în afara site-ului.
 */
class LocalSeo extends Page
{
    protected string $view = 'filament.pages.local-seo';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'SEO local și AI';

    protected static ?string $title = 'Vizibilitate în toată Moldova (SEO local și asistenți AI)';

    protected static ?int $navigationSort = 9;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function mount(): void
    {
        $seo = Setting::get('seo', []);
        $this->form->fill(['google' => $seo['google'] ?? null, 'bing' => $seo['bing'] ?? null, 'region' => null, 'note_ro' => null, 'note_ru' => null, 'is_published' => true]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Verificarea site-ului')->columns(2)
                ->description('Lipiți doar codul din eticheta meta primită de la Google Search Console, respectiv Bing Webmaster Tools (valoarea din content="…"). Apare în antetul fiecărei pagini.')
                ->schema([
                    TextInput::make('google')->label('Cod Google Search Console')->maxLength(120)->regex('/^[A-Za-z0-9_\-]*$/')->validationMessages(['regex' => 'Lipiți doar codul, fără eticheta meta.']),
                    TextInput::make('bing')->label('Cod Bing Webmaster Tools')->maxLength(120)->regex('/^[A-Za-z0-9_\-]*$/')->validationMessages(['regex' => 'Lipiți doar codul, fără eticheta meta.'])
                        ->helperText('Bing alimentează și căutarea din ChatGPT și Copilot.'),
                ]),
            Section::make('Pagina unui raion')->columns(2)
                ->description('Fiecare raion are o pagină proprie în română și în rusă, generată din regulile de livrare. Aici puteți adăuga o notă proprie (zile de livrare, punct de predare, agentul din zonă) sau ascunde pagina.')
                ->schema([
                    Select::make('region')->label('Raion / municipiu')->options(collect(config('local_seo.regions'))->map(fn ($r) => $r['district'])->all())->searchable()->live()->columnSpanFull()
                        ->afterStateUpdated(function ($state, $set) {
                            $p = $state ? LocalPage::query()->where('slug', $state)->first() : null;
                            $set('note_ro', $p?->note_ro);
                            $set('note_ru', $p?->note_ru);
                            $set('is_published', $p?->is_published ?? true);
                        }),
                    Textarea::make('note_ro')->label('Notă în română')->rows(4)->maxLength(1500)->helperText('Scrieți numai informații reale: apar public pe pagină.'),
                    Textarea::make('note_ru')->label('Notă în rusă')->rows(4)->maxLength(1500),
                    Toggle::make('is_published')->label('Pagina este publicată'),
                ]),
        ]);
    }

    public function save(): void
    {
        $d = $this->form->getState();
        $old = Setting::get('seo', []);
        $new = ['google' => trim((string) ($d['google'] ?? '')) ?: null, 'bing' => trim((string) ($d['bing'] ?? '')) ?: null];
        if ($new != array_intersect_key($old + ['google' => null, 'bing' => null], $new)) {
            Setting::put('seo', $new);
            AuditLog::record('settings.seo', null, $old, $new);
        }
        if ($slug = $d['region'] ?? null) {
            abort_unless(isset(config('local_seo.regions')[$slug]), 404);
            $p = LocalPage::query()->firstOrNew(['slug' => $slug]);
            $before = $p->exists ? $p->only(['note_ro', 'note_ru', 'is_published']) : null;
            $p->fill(['note_ro' => trim((string) ($d['note_ro'] ?? '')) ?: null, 'note_ru' => trim((string) ($d['note_ru'] ?? '')) ?: null, 'is_published' => (bool) ($d['is_published'] ?? true)])->save();
            AuditLog::record('local_page.save', $p, $before, $p->only(['note_ro', 'note_ru', 'is_published']));
        }
        Notification::make()->title('Salvat.')->success()->send();
    }

    protected function getViewData(): array
    {
        $rows = LocalPage::query()->get()->keyBy('slug');

        return [
            'staging' => (bool) config('argento.staging'),
            'regions' => config('local_seo.regions'),
            'rows' => $rows,
            'seo' => Setting::get('seo', []),
        ];
    }
}
