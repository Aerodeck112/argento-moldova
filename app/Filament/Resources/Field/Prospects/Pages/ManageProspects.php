<?php

namespace App\Filament\Resources\Field\Prospects\Pages;

use App\Filament\Resources\Field\Prospects\ProspectsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use App\Services\RadarService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class ManageProspects extends ManageRecords
{
    protected static string $resource = ProspectsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('Importă fișier (CSV / XLSX)')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Prima linie = antet. Coloane recunoscute: denumire, idno, sector, activitate, raion, localitate, adresa, telefon, email, site, contact, punct comercial. Duplicatele (același IDNO la aceeași adresă, același telefon sau aceeași adresă) nu se importă; sucursalele la altă adresă se păstrează.')
                ->schema([
                    FileUpload::make('file')->label('Fișier')->disk('local')->directory('radar-imports')->maxSize(10240)->required()->storeFileNamesIn('filename')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
                    TextInput::make('source')->label('Sursa datelor')->required()->maxLength(120)->placeholder('ex. listă proprie a agenților, registru achiziționat'),
                    Textarea::make('license')->label('Dreptul de reutilizare')->required()->maxLength(500)->helperText('De unde provine fișierul și în ce bază poate fi folosit (date proprii, date deschise cu licența X, contract cu furnizorul Y).'),
                    DatePicker::make('verified_on')->label('Datele au fost verificate la sursă la data')->maxDate(now()),
                ])
                ->action(function (array $data) {
                    @set_time_limit(300);
                    try {
                        $b = app(RadarService::class)->import(Storage::disk('local')->path($data['file']), $data['filename'] ?? $data['file'], $data['source'], $data['license'], $data['verified_on'] ?? null, auth()->user());
                        Notification::make()->title('Import încheiat')->body("Rânduri: {$b->rows_total} · adăugate: {$b->rows_created} · duplicate: {$b->rows_duplicate} · invalide: {$b->rows_invalid}")->success()->persistent()->send();
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        Notification::make()->title('Fișier respins')->body(collect($e->errors())->flatten()->implode(' '))->danger()->persistent()->send();
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }
                }),
            CreateAction::make()->label('Adaugă manual')->mutateDataUsing(fn (array $data) => $data + ['created_by' => auth()->id(), 'status' => 'new', 'confirmed' => []]),
        ];
    }
}
