<?php

namespace App\Filament\Resources\PartnerRequests\Pages;

use App\Filament\Resources\PartnerRequests\PartnerRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartnerRequests extends ListRecords
{
    protected static string $resource = PartnerRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
