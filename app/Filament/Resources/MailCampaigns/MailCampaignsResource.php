<?php

namespace App\Filament\Resources\MailCampaigns;

use App\Filament\Resources\MailCampaigns\Pages\ManageMailCampaigns;
use App\Models\MailCampaign;
use App\Models\MailContact;
use App\Services\Marketing;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class MailCampaignsResource extends Resource
{
    protected static ?string $model = MailCampaign::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Campanii email';

    protected static ?string $modelLabel = 'campanie';

    protected static ?string $pluralModelLabel = 'campanii email';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Denumire internă')->required()->maxLength(255)->placeholder('ex. Ofertă șuruburi acoperiș – martie'),
            TextInput::make('subject')->label('Subiectul emailului')->required()->maxLength(150),
            CheckboxList::make('segments')->label('Cui trimitem')->options(MailContact::SEGMENTS)->columns(2)->required()
                ->descriptions(fn () => collect(MailContact::SEGMENTS)->map(fn ($l, $k) => MailContact::query()->where('status', 'active')->where('segment', $k)->count().' contacte active')->all()),
            RichEditor::make('body')->label('Mesaj')->required()->columnSpanFull()
                ->toolbarButtons(['bold', 'italic', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'undo', 'redo'])
                ->helperText('Câmpuri: {{nume}} și {{firma}} se înlocuiesc cu datele contactului. Datele firmei și legătura de dezabonare se adaugă automat la sfârșit.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        $fail = fn (ValidationException $e) => Notification::make()->title('Nu se poate')->body(collect($e->errors())->flatten()->implode(' '))->danger()->persistent()->send();

        return $table
            ->columns([
                TextColumn::make('name')->label('Campanie')->searchable()->description(fn (MailCampaign $r) => $r->subject)->wrap(),
                TextColumn::make('segments')->label('Segmente')->formatStateUsing(fn ($state) => MailContact::SEGMENTS[$state] ?? $state)->badge(),
                TextColumn::make('status')->label('Stare')->badge()->formatStateUsing(fn ($state) => MailCampaign::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['draft' => 'gray', 'sending' => 'warning', 'paused' => 'info', 'sent' => 'success'][$state] ?? 'gray'),
                TextColumn::make('progress')->label('Trimise')->state(fn (MailCampaign $r) => $r->status === 'draft' ? '—' : $r->sent.' / '.$r->total.($r->failed ? ' · '.$r->failed.' eșuate' : '')),
                TextColumn::make('started_at')->label('Pornită')->dateTime('d.m.Y H:i')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('test')->label('Probă')->icon('heroicon-o-paper-airplane')->color('gray')
                    ->modalDescription('Trimite acest email, cu date de exemplu, la o singură adresă.')
                    ->schema([TextInput::make('to')->label('Către')->email()->required()->default(fn () => auth()->user()->email)])
                    ->action(function (MailCampaign $r, array $data) {
                        try {
                            app(Marketing::class)->sendTest($r, $data['to']);
                            Notification::make()->title('Proba a fost trimisă către '.$data['to'])->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Trimiterea a eșuat')->body(mb_substr($e->getMessage(), 0, 500))->danger()->persistent()->send();
                        }
                    }),
                Action::make('start')->label(fn (MailCampaign $r) => $r->status === 'paused' ? 'Reia' : 'Trimite')->icon('heroicon-o-play')->color('success')
                    ->visible(fn (MailCampaign $r) => in_array($r->status, ['draft', 'paused'], true))->requiresConfirmation()
                    ->modalHeading('Trimiteți campania?')
                    ->modalDescription(fn (MailCampaign $r) => $r->status === 'paused' ? 'Trimiterea continuă de unde a rămas.' : 'Campania pleacă acum către '.app(Marketing::class)->audience($r->segments ?? [])->count().' contacte active din segmentele alese. Trimiterea se face în tranșe, la fiecare 5 minute, și nu mai poate fi retrasă pentru mesajele deja plecate.')
                    ->action(function (MailCampaign $r) use ($fail) {
                        try {
                            $n = app(Marketing::class)->start($r);
                            Notification::make()->title("Campanie pornită: $n destinatari")->success()->send();
                        } catch (ValidationException $e) {
                            $fail($e);
                        }
                    }),
                Action::make('pause')->label('Pauză')->icon('heroicon-o-pause')->color('warning')->visible(fn (MailCampaign $r) => $r->status === 'sending')
                    ->action(fn (MailCampaign $r) => $r->update(['status' => 'paused'])),
                EditAction::make()->visible(fn (MailCampaign $r) => $r->status === 'draft'),
                DeleteAction::make()->visible(fn (MailCampaign $r) => $r->status === 'draft'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMailCampaigns::route('/')];
    }
}
