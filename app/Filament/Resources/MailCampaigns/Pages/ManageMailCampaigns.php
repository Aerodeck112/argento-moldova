<?php

namespace App\Filament\Resources\MailCampaigns\Pages;

use App\Filament\Resources\MailCampaigns\MailCampaignsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMailCampaigns extends ManageRecords
{
    protected static string $resource = MailCampaignsResource::class;

    public function getSubheading(): ?string
    {
        return config('argento.staging') ? 'Site-ul este în staging: campaniile pot fi pregătite și probate, dar nu pot fi pornite.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Campanie nouă')->modalWidth('4xl')->mutateDataUsing(fn (array $data) => $data + ['created_by' => auth()->id(), 'status' => 'draft'])];
    }
}
