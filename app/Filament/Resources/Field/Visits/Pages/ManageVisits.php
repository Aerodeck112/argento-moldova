<?php

namespace App\Filament\Resources\Field\Visits\Pages;

use App\Filament\Resources\Field\Visits\VisitsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVisits extends ManageRecords
{
    protected static string $resource = VisitsResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
