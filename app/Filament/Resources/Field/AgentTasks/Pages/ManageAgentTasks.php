<?php

namespace App\Filament\Resources\Field\AgentTasks\Pages;

use App\Filament\Resources\Field\AgentTasks\AgentTasksResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAgentTasks extends ManageRecords
{
    protected static string $resource = AgentTasksResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Sarcină nouă')->mutateDataUsing(fn (array $data) => $data + ['type' => 'admin', 'status' => 'open', 'created_by' => auth()->id()])];
    }
}
