<?php

namespace App\Filament\Resources\Field\Contracts\Pages;

use App\Filament\Resources\Field\Contracts\ContractsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContracts extends ManageRecords
{
    protected static string $resource = ContractsResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
