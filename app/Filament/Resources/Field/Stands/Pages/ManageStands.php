<?php

namespace App\Filament\Resources\Field\Stands\Pages;

use App\Filament\Resources\Field\Stands\StandsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use App\Models\StandEvent;

class ManageStands extends ManageRecords
{
    protected static string $resource = StandsResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Stand nou')->mutateDataUsing(fn (array $data) => $data + ['status' => 'approved'])
            ->after(fn ($record) => StandEvent::query()->create(['stand_id' => $record->id, 'type' => 'approved', 'user_id' => auth()->id(), 'outlet_id' => $record->outlet_id, 'note' => 'Înregistrat de administrator.']))];
    }
}
