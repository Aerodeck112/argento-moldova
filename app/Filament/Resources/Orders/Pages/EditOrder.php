<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Domain\Support\Money;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\AccountingQueue;
use App\Services\ApprovalService;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Comanda '.$this->record->number;
    }

    private function done(string $message): void
    {
        $this->record->refresh();
        $this->fillForm();
        Notification::make()->title($message)->success()->send();
    }

    protected function getHeaderActions(): array
    {
        $isAdmin = fn () => auth()->user()->isAdmin();
        $acc = fn (array $from) => fn (Order $record) => in_array($record->accounting_status, $from, true);

        return [
            // ——— decizii de administrator ———
            Action::make('approve')->label('Aprobă comanda')->color('success')->icon('heroicon-o-check')
                ->visible(fn (Order $record) => $isAdmin() && in_array($record->approval_status, ['pending', 'recheck'], true) && $record->status === 'awaiting_approval')
                ->requiresConfirmation()->modalDescription('Comanda devine fermă și intră în coada contabilității cu prețurile acceptate.')
                ->action(function (Order $record) {
                    app(ApprovalService::class)->decideOrder($record, auth()->user(), 'approved', null);
                    $this->done('Comandă aprobată.');
                }),
            Action::make('reject')->label('Refuză')->color('danger')->icon('heroicon-o-x-mark')
                ->visible(fn (Order $record) => $isAdmin() && in_array($record->approval_status, ['pending', 'recheck'], true))
                ->modalSubmitActionLabel('Refuză comanda')->schema([Textarea::make('reason')->label('Motivul (îl vede clientul)')->required()->rows(3)])
                ->action(function (Order $record, array $data) {
                    app(ApprovalService::class)->decideOrder($record, auth()->user(), 'rejected', $data['reason']);
                    $this->done('Comandă refuzată; rezervările de stoc au fost eliberate.');
                }),
            Action::make('quote')->label('Trimite oferta de transport')->color('warning')->icon('heroicon-o-truck')
                ->visible(fn (Order $record) => $isAdmin() && $record->status === 'awaiting_quote' && $record->shipping_status !== 'quote_accepted')
                ->schema([
                    TextInput::make('fee')->label('Cost transport (MDL)')->numeric()->minValue(0)->required(),
                    TextInput::make('note')->label('Precizare pentru client')->maxLength(300),
                ])
                ->action(function (Order $record, array $data) {
                    app(OrderService::class)->setShippingQuote($record, Money::fromDecimal($data['fee']), $data['note'] ?? null);
                    $this->done('Oferta a fost trimisă; comanda devine fermă numai după acceptul clientului.');
                }),
            Action::make('status')->label('Schimbă starea')->icon('heroicon-o-arrows-right-left')
                ->visible(fn (Order $record) => $isAdmin() && app(OrderService::class)->allowedTransitions($record) !== [])
                ->schema(fn (Order $record) => [
                    Select::make('to')->label('Stare nouă')->required()
                        ->options(collect(app(OrderService::class)->allowedTransitions($record))->mapWithKeys(fn ($s) => [$s => Order::STATUS_LABELS[$s]])),
                    Textarea::make('message')->label('Mesaj')->rows(2),
                    Toggle::make('public')->label('Mesajul este vizibil clientului')->default(true),
                ])
                ->action(function (Order $record, array $data) {
                    app(OrderService::class)->changeStatus($record, $data['to'], $data['message'] ?? null, (bool) $data['public']);
                    $this->done('Stare actualizată.');
                }),

            // ——— coada contabilei ———
            Action::make('take')->label('Preiau comanda')->color('primary')->icon('heroicon-o-hand-raised')
                ->visible($acc(['approved', 'mapping_error']))
                ->action(function (Order $record) {
                    app(AccountingQueue::class)->move($record, 'to_pick', auth()->user());
                    $this->done('Comanda este la dumneavoastră.');
                }),
            Action::make('push1c')->label('Trimite în 1C')->color('primary')->icon('heroicon-o-paper-airplane')
                ->visible(fn (Order $record) => in_array($record->accounting_status, ['to_pick', 'sent'], true))
                ->requiresConfirmation()->modalDescription(fn () => 'Adaptor activ: '.app(\App\Domain\Onec\OnecAdapter::class)->name().'. Aceeași comandă nu poate crea două documente: retrimiterea folosește aceeași cheie.')
                ->action(function (Order $record) {
                    $log = app(\App\Services\OnecSync::class)->pushOrder($record, auth()->user());
                    $this->record->refresh();
                    $this->fillForm();
                    $n = Notification::make();
                    match ($log->status) {
                        'confirmed' => $n->title('1C a confirmat documentul '.$log->external_key.'.')->success(),
                        'mapping_error' => $n->title('Eroare de mapare')->body($log->error)->danger()->persistent(),
                        'sent' => $n->title('Trimisă, fără răspuns')->body('Rezultatul va fi reconciliat automat la următoarea rulare. '.$log->error)->warning()->persistent(),
                        default => $n->title('1C nu a putut fi contactat')->body($log->error.' Se reîncearcă automat.')->warning()->persistent(),
                    };
                    $n->send();
                }),
            Action::make('sent')->label('Marchează trimisă manual')->color('gray')->icon('heroicon-o-pencil-square')
                ->visible($acc(['to_pick']))
                ->action(function (Order $record) {
                    app(AccountingQueue::class)->move($record, 'sent', auth()->user(), 'Introdusă manual din exportul structurat.');
                    $this->done('Marcată ca trimisă.');
                }),
            Action::make('confirm1c')->label('Confirmă nr. document 1C')->color('success')->icon('heroicon-o-check-badge')
                ->visible($acc(['sent']))
                ->schema([TextInput::make('onec_ref')->label('Număr document 1C')->required()->maxLength(64)])
                ->action(function (Order $record, array $data) {
                    app(AccountingQueue::class)->move($record, 'confirmed_1c', auth()->user(), 'Referință introdusă manual.', $data['onec_ref']);
                    $this->done('Referința 1C a fost salvată.');
                }),
            Action::make('invoiced')->label('Facturare')->icon('heroicon-o-document-check')
                ->visible($acc(['confirmed_1c', 'invoiced_partial']))
                ->schema(fn (Order $record) => [Select::make('to')->label('Stare')->required()->options(array_intersect_key(Order::ACCOUNTING_LABELS, array_flip(AccountingQueue::TRANSITIONS[$record->accounting_status])))])
                ->action(function (Order $record, array $data) {
                    app(AccountingQueue::class)->move($record, $data['to'], auth()->user(), 'Marcată manual; facturile se emit în 1C.');
                    $this->done('Stare de facturare actualizată.');
                }),
            ActionGroup::make([
                Action::make('mapping_error')->label('Eroare de mapare')->color('danger')->icon('heroicon-o-exclamation-triangle')
                    ->visible($acc(['approved', 'to_pick', 'sent']))
                    ->schema([Textarea::make('note')->label('Ce nu se regăsește în 1C')->required()->rows(3)])
                    ->action(function (Order $record, array $data) {
                        app(AccountingQueue::class)->move($record, 'mapping_error', auth()->user(), $data['note']);
                        $this->done('Eroarea a fost înregistrată.');
                    }),
                Action::make('correction')->label('Cere corecții')->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->visible(fn (Order $record) => $record->accounting_status !== null)
                    ->schema([Textarea::make('note')->label('Ce trebuie corectat')->required()->rows(3)])
                    ->action(function (Order $record, array $data) {
                        app(AccountingQueue::class)->requestCorrection($record, auth()->user(), $data['note']);
                        $this->done('Cererea de corecții a fost notată în istoricul comenzii.');
                    }),
                Action::make('csv')->label('Export CSV pentru 1C')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Order $record) => response()->streamDownload(fn () => print (app(AccountingQueue::class)->exportCsv($record)), "comanda-{$record->number}.csv", ['Content-Type' => 'text/csv; charset=UTF-8'])),
                Action::make('json')->label('Export JSON pentru 1C')->icon('heroicon-o-code-bracket')
                    ->action(fn (Order $record) => response()->streamDownload(fn () => print (json_encode(app(AccountingQueue::class)->exportArray($record), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), "comanda-{$record->number}.json", ['Content-Type' => 'application/json'])),
                Action::make('track')->label('Pagina clientului')->icon('heroicon-o-eye')->url(fn (Order $record) => $record->trackUrl(), shouldOpenInNewTab: true),
            ])->label('Mai multe')->button()->color('gray'),
        ];
    }

    /** Din formular se salvează numai nota internă și responsabilul; restul trece prin servicii, cu jurnal. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return array_intersect_key($data, array_flip(['internal_note', 'accountant_id']));
    }
}
