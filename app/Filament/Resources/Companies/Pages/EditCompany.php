<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use App\Services\ApprovalService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        $decide = function (string $decision, string $ok) {
            return function (Company $record, array $data) use ($decision, $ok) {
                app(ApprovalService::class)->decideCompany($record, auth()->user(), $decision, $data['reason'] ?? null);
                $this->record->refresh();
                Notification::make()->title($ok)->success()->send();
            };
        };
        $admin = fn () => auth()->user()->isAdmin();

        return [
            Action::make('approveCompany')->label('Aprobă clientul')->color('success')->icon('heroicon-o-check')
                ->visible(fn (Company $record) => $admin() && $record->status !== 'approved')
                ->requiresConfirmation()->modalDescription('Aprobarea clientului nu aprobă și condițiile comerciale: acestea se decid separat, mai jos.')
                ->action($decide('approved', 'Client aprobat.')),
            Action::make('rejectCompany')->label('Refuză')->color('danger')
                ->visible(fn (Company $record) => $admin() && $record->status === 'pending')
                ->schema([Textarea::make('reason')->label('Motiv')->required()])->action($decide('rejected', 'Client refuzat.')),
            Action::make('suspendCompany')->label('Suspendă')->color('danger')
                ->visible(fn (Company $record) => $admin() && $record->status === 'approved')
                ->schema([Textarea::make('reason')->label('Motiv')->required()])->action($decide('suspended', 'Client suspendat: nu mai poate plasa comenzi B2B.')),
        ];
    }
}
