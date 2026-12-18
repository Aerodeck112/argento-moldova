<?php

namespace App\Filament\Resources\MailContacts\Pages;

use App\Filament\Resources\MailContacts\MailContactsResource;
use App\Models\MailContact;
use App\Services\Marketing;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Storage;

class ManageMailContacts extends ManageRecords
{
    protected static string $resource = MailContactsResource::class;

    public function getSubheading(): ?string
    {
        $n = MailContact::query()->where('status', 'active')->selectRaw('segment, count(*) n')->groupBy('segment')->pluck('n', 'segment');

        return 'Active pe segmente: '.collect(MailContact::SEGMENTS)->map(fn ($label, $k) => $label.' '.(int) ($n[$k] ?? 0))->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        $line = fn (array $s) => "Adăugate: {$s['created']} · existau deja: {$s['exists']} · dezabonate (neatinse): {$s['unsubscribed']} · adrese nevalide: {$s['invalid']}";

        return [
            Action::make('import')->label('Importă CSV')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Prima linie = antet. Coloane: email (obligatoriu), nume, firma, telefon, raion. Adresele dezabonate nu sunt reactivate.')
                ->schema([
                    FileUpload::make('file')->label('Fișier CSV')->disk('local')->directory('mail-imports')->maxSize(5120)->required()->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel']),
                    Select::make('segment')->options(MailContact::SEGMENTS)->required()->native(false),
                    Select::make('basis')->label('Temeiul contactării')->options(MailContact::BASES)->required()->native(false),
                    TextInput::make('source')->label('De unde provine lista')->required()->maxLength(160)->placeholder('ex. clienți din 1C, participanți târg 2026'),
                ])
                ->action(function (array $data) use ($line) {
                    try {
                        $s = app(Marketing::class)->importCsv(Storage::disk('local')->path($data['file']), $data['segment'], $data['basis'], $data['source'], auth()->id());
                        Notification::make()->title('Import încheiat')->body($line($s))->success()->persistent()->send();
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        Notification::make()->title('Fișier respins')->body(collect($e->errors())->flatten()->implode(' '))->danger()->persistent()->send();
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }
                }),
            Action::make('customers')->label('Adaugă clienții din magazin')->icon('heroicon-o-shopping-bag')->color('gray')->requiresConfirmation()
                ->modalDescription('Adaugă în segmentul „Retail” adresele de email ale persoanelor care au plasat comenzi în magazin, ca relație comercială existentă. Fiecare email trimis are legătură de dezabonare.')
                ->action(function () use ($line) {
                    $s = app(Marketing::class)->addRetailCustomers(auth()->id());
                    Notification::make()->title('Clienți adăugați')->body($line($s))->success()->persistent()->send();
                }),
            CreateAction::make()->label('Adaugă contact')->mutateDataUsing(fn (array $data) => $data + ['status' => 'active', 'created_by' => auth()->id(), 'consent_at' => $data['basis'] === 'consent' ? now() : null]),
        ];
    }
}
