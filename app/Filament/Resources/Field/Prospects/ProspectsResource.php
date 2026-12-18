<?php

namespace App\Filament\Resources\Field\Prospects;

use App\Filament\Resources\Field\Prospects\Pages\ManageProspects;
use App\Models\Prospect;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\User;
use App\Services\RadarService;

class ProspectsResource extends Resource
{
    protected static ?string $model = Prospect::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static string|\UnitEnum|null $navigationGroup = 'Teren și Radar';

    protected static ?string $navigationLabel = 'Radar — prospecți';

    protected static ?string $modelLabel = 'prospect';

    protected static ?string $pluralModelLabel = 'prospecți';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['admin'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Denumire')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('idno')->label('IDNO')->length(13)->regex('/^\d{13}$/'),
            Select::make('sector')->options(Prospect::SECTORS),
            TextInput::make('activity')->label('Activitate')->maxLength(255)->columnSpanFull(),
            Select::make('district')->label('Raion / municipiu')->options(array_combine(config('moldova.districts'), config('moldova.districts')))->searchable(),
            TextInput::make('locality_name')->label('Localitate')->maxLength(160),
            TextInput::make('address')->label('Adresă (sediu / punct)')->maxLength(255)->columnSpanFull(),
            TextInput::make('phone')->label('Telefon profesional')->maxLength(32),
            TextInput::make('email')->label('Email profesional')->email()->maxLength(255),
            TextInput::make('website')->label('Site')->maxLength(255),
            TextInput::make('source_url')->label('Pagina-sursă')->url()->maxLength(500)->columnSpanFull(),
            TextInput::make('contact_name')->label('Persoană de contact')->maxLength(255),
            TextInput::make('source')->label('Sursa datelor')->required()->maxLength(120)->default('introdus manual'),
            DatePicker::make('verified_on')->label('Verificat la sursă la data'),
            Select::make('has_outlet')->label('Punct comercial')->options([1 => 'confirmat', 0 => 'nu are'])->placeholder('necunoscut'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Denumire')->searchable()->sortable()->description(fn (Prospect $r) => trim(($r->locality_name ?? '').($r->address ? ', '.$r->address : ''))),
                TextColumn::make('sector')->formatStateUsing(fn ($state) => Prospect::SECTORS[$state] ?? '—')->toggleable(),
                TextColumn::make('district')->label('Raion')->sortable()->searchable(),
                TextColumn::make('score')->label('Scor')->state(fn (Prospect $r) => app(RadarService::class)->score($r)['score'])->badge()
                    ->color(fn ($state) => $state >= 70 ? 'success' : ($state >= 40 ? 'warning' : 'gray'))
                    ->tooltip(fn (Prospect $r) => collect(app(RadarService::class)->score($r)['parts'])->map(fn ($p) => "{$p['label']}: {$p['points']}/{$p['max']} ({$p['why']})")->implode(' · ')),
                TextColumn::make('source')->label('Sursă')->description(fn (Prospect $r) => $r->verified_on ? 'verificat '.$r->verified_on->format('d.m.Y') : 'neverificat')->toggleable(),
                TextColumn::make('email')->label('Email')->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => Prospect::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['new' => 'gray', 'approved' => 'info', 'visited' => 'warning', 'converted' => 'success', 'rejected' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('agent.name')->label('Agent')->placeholder('nealocat'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Stare')->options(Prospect::STATUSES),
                SelectFilter::make('sector')->options(Prospect::SECTORS),
                SelectFilter::make('source')->label('Sursă')->options(fn () => Prospect::query()->distinct()->orderBy('source')->pluck('source', 'source')->all()),
                SelectFilter::make('district')->label('Raion')->options(array_combine(config('moldova.districts'), config('moldova.districts')))->searchable(),
                SelectFilter::make('agent_id')->label('Agent')->options(fn () => User::query()->where('role', 'agent')->where('is_active', true)->pluck('name', 'id')),
            ])
            ->recordActions([
                Action::make('score')->label('Scor')->icon('heroicon-o-calculator')->color('gray')->modalSubmitAction(false)->modalCancelActionLabel('Închide')
                    ->modalHeading(fn (Prospect $r) => 'Scor: '.$r->name)
                    ->modalContent(fn (Prospect $r) => view('admin.field.score', ['p' => $r, 's' => app(RadarService::class)->score($r)])),
                Action::make('approve')->label('Alocă agentului')->icon('heroicon-o-user-plus')->visible(fn (Prospect $r) => in_array($r->status, ['new', 'approved', 'rejected'], true))
                    ->modalDescription('Prospectul este alocat agentului și se creează o sarcină de vizită. Firmei nu i se trimite nimic.')
                    ->schema([
                        Select::make('agent_id')->label('Agent')->options(fn () => User::query()->where('role', 'agent')->where('is_active', true)->pluck('name', 'id'))->required()->default(fn (Prospect $r) => $r->agent_id),
                        DatePicker::make('due_on')->label('Vizită până la'),
                    ])
                    ->action(function (Prospect $r, array $data) {
                        app(RadarService::class)->approve($r, User::query()->findOrFail($data['agent_id']), $data['due_on'] ?? null, auth()->user());
                        Notification::make()->title('Prospect alocat; sarcina de vizită a fost creată.')->success()->send();
                    }),
                Action::make('reject')->label('Respinge')->color('danger')->icon('heroicon-o-x-mark')->visible(fn (Prospect $r) => in_array($r->status, ['new', 'approved'], true))
                    ->schema([Textarea::make('reason')->label('Motiv')->required()->maxLength(500)])
                    ->action(function (Prospect $r, array $data) {
                        $r->update(['status' => 'rejected', 'reject_reason' => $data['reason']]);
                        \App\Models\AgentTask::query()->where('dedup_key', 'papp:'.$r->id)->where('status', 'open')->update(['status' => 'cancelled', 'closed_at' => now()]);
                        \App\Models\AuditLog::record('radar.rejected', $r, null, ['reason' => $data['reason']]);
                    }),
                Action::make('source')->label('Sursa')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->visible(fn (Prospect $r) => (bool) $r->source_url)
                    ->url(fn (Prospect $r) => $r->source_url, true),
                Action::make('verify')->label('Verificat')->icon('heroicon-o-check-badge')->color('success')->visible(fn (Prospect $r) => $r->verified_on === null)
                    ->requiresConfirmation()->modalDescription('Confirmați că ați verificat datele firmei la sursă (denumire, contact, adresă).')
                    ->action(function (Prospect $r) {
                        $r->update(['verified_on' => now()->toDateString()]);
                        \App\Models\AuditLog::record('radar.verified', $r);
                    }),
                Action::make('mail')->label('În lista de email')->icon('heroicon-o-envelope')->color('gray')
                    ->visible(fn (Prospect $r) => $r->email && $r->status !== 'rejected' && ! \App\Models\MailContact::query()->where('email', mb_strtolower($r->email))->exists())
                    ->modalDescription('Contactul intră în lista de email marketing, în segmentul potrivit sectorului. Nu i se trimite nimic acum; va primi doar campaniile pe care le porniți.')
                    ->schema([Select::make('basis')->label('Temeiul contactării')->options(array_diff_key(\App\Models\MailContact::BASES, ['client' => 1]))->required()->default('public_b2b')->native(false)
                        ->helperText('„Adresă publică de firmă” se folosește doar pentru adrese generale ale unei firme (office@, info@), nu pentru adrese personale.')])
                    ->action(function (Prospect $r, array $data) {
                        $res = app(\App\Services\Marketing::class)->addProspect($r, $data['basis'], auth()->id());
                        \App\Models\AuditLog::record('marketing.prospect_added', $r, null, ['basis' => $data['basis'], 'result' => $res]);
                        Notification::make()->title(['created' => 'Adăugat în lista de email', 'exists' => 'Adresa este deja în listă', 'unsubscribed' => 'Adresa este dezabonată și rămâne blocată', 'invalid' => 'Adresa de email nu este validă'][$res])->{$res === 'created' ? 'success' : 'warning'}()->send();
                    }),
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageProspects::route('/')];
    }
}
