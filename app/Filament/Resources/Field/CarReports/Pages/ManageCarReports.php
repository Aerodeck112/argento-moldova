<?php

namespace App\Filament\Resources\Field\CarReports\Pages;

use App\Filament\Resources\Field\CarReports\CarReportsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCarReports extends ManageRecords
{
    protected static string $resource = CarReportsResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
