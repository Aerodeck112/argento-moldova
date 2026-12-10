<?php

namespace App\Filament\Resources\Field\StandModels\Pages;

use App\Filament\Resources\Field\StandModels\StandModelsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStandModels extends ManageRecords
{
    protected static string $resource = StandModelsResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
